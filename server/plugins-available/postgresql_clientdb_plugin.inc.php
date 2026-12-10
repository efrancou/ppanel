<?php

/*
Copyright (c) 2024, Till Brehm, ISPConfig UG
All rights reserved.

Redistribution and use in source and binary forms, with or without modification,
are permitted provided that the following conditions are met:

    * Redistributions of source code must retain the above copyright notice,
      this list of conditions and the following disclaimer.
    * Redistributions in binary form must reproduce the above copyright notice,
      this list of conditions and the following disclaimer in the documentation
      and/or other materials provided with the distribution.
    * Neither the name of ISPConfig nor the names of its contributors
      may be used to endorse or promote products derived from this software without
      specific prior written permission.

THIS SOFTWARE IS PROVIDED BY THE COPYRIGHT HOLDERS AND CONTRIBUTORS "AS IS" AND
ANY EXPRESS OR IMPLIED WARRANTIES, INCLUDING, BUT NOT LIMITED TO, THE IMPLIED
WARRANTIES OF MERCHANTABILITY AND FITNESS FOR A PARTICULAR PURPOSE ARE DISCLAIMED.
IN NO EVENT SHALL THE COPYRIGHT OWNER OR CONTRIBUTORS BE LIABLE FOR ANY DIRECT,
INDIRECT, INCIDENTAL, SPECIAL, EXEMPLARY, OR CONSEQUENTIAL DAMAGES (INCLUDING,
BUT NOT LIMITED TO, PROCUREMENT OF SUBSTITUTE GOODS OR SERVICES; LOSS OF USE,
DATA, OR PROFITS; OR BUSINESS INTERRUPTION) HOWEVER CAUSED AND ON ANY THEORY
OF LIABILITY, WHETHER IN CONTRACT, STRICT LIABILITY, OR TORT (INCLUDING
NEGLIGENCE OR OTHERWISE) ARISING IN ANY WAY OUT OF THE USE OF THIS SOFTWARE,
EVEN IF ADVISED OF THE POSSIBILITY OF SUCH DAMAGE.
*/

class postgresql_clientdb_plugin {

	var $plugin_name = 'postgresql_clientdb_plugin';
	var $class_name = 'postgresql_clientdb_plugin';

	var $denylist_user = ['root', 'postgres', 'ispconfig','pg_signal_backend','pg_read_all_data','pg_write_all_data','pg_monitor','pg_read_all_settings','pg_read_all_stats','pg_execute_server_program','pg_stat_statements','pg_database_owner'];
	var $denylist_database = ['postgres', 'template0', 'template1','pg_catalog','information_schema','pg_toast'];

	/** @var postgres|null */
	var $link = null;
	/** @var string  */
	var $clientdb_host = 'localhost';
	/** @var string  */
	var $clientdb_user;
	/** @var string  */
	var $clientdb_password;

	var $psql_error = '';

	var $pg_hba_path = null;

	var $pg_min_version = 14;

	//* This function is called during ISPConfig installation to determine
	//  if a symlink shall be created for this plugin.
	function onInstall() {
		global $conf;

		if($conf['services']['db']) {
			return true;
		} else {
			return false;
		}
	}


	/*
	 	This function is called when the plugin is loaded
	*/

	function onLoad() {
		global $app;

		/*
		Register for the events
		*/

		//* Databases
		$app->plugins->registerEvent('database_insert', $this->plugin_name, 'dbInsert');
		$app->plugins->registerEvent('database_update', $this->plugin_name, 'dbUpdate');
		$app->plugins->registerEvent('database_delete', $this->plugin_name, 'dbDelete');

		//* Database users
		// $app->plugins->registerEvent('database_user_insert', $this->plugin_name, 'dbUserInsert'); <- stale user accounts are useless ;)
		$app->plugins->registerEvent('database_user_update', $this->plugin_name, 'dbUserUpdate');
		//$app->plugins->registerEvent('database_user_delete', $this->plugin_name, 'dbUserDelete');
	}

	function dbInsert($event_name, $data) {
		global $app, $conf;

		if($data['new']['type'] != 'postgresql') {
			return;
		}

		if(!$this->pg_connect()) return;

		//* a database that exists already was not created by ISPConfig, its record is removed (a mirror may share the database server)
		if($conf['mirror_server_id'] == 0) {
			$result = pg_query_params($this->link, 'SELECT 1 FROM pg_database WHERE datname = $1', array(strtolower($data['new']['database_name'])));
			if($result && pg_num_rows($result) > 0) {
				$app->log('Database ' . $data['new']['database_name'] . ' exists already, the database record is removed.', LOGLEVEL_WARN);
				$app->db->query('DELETE FROM `web_database` WHERE `database_id` = ? AND `server_id` = ?', $data['new']['database_id'], $data['new']['server_id']);
				$app->uses('clientdb_conflicts');
				$app->clientdb_conflicts->add($data['new']['database_id'], $data['new']['database_name'], '');
				return;
			}
		}

		// Create the database
		$db_create_success = $this->createDatabase($data['new']);

		// Create the database users if database is active
		if($db_create_success) {
			if($data['new']['active'] == 'y') {
				$db_user = $app->db->queryOneRecord('SELECT * FROM `web_database_user` WHERE `database_user_id` = ?', $data['new']['database_user_id']);
				$db_ro_user = $app->db->queryOneRecord('SELECT * FROM `web_database_user` WHERE `database_user_id` = ?', $data['new']['database_ro_user_id']);
				$host_list = $this->getHostList($data['new']);

				$this->createDBUser($data['new']['database_name'],$db_user,$host_list,'rw');
				if(!empty($db_ro_user)) $this->createDBUser($data['new']['database_name'],$db_ro_user,$host_list,'r');
			}

			// Reload postgres
			$this->pg_reload_service();
		}

	}

	function dbUpdate($event_name, $data) {
		global $app;

		if($data['new']['type'] != 'postgresql') {
			return;
		}

		//* a record whose name was refused on this server keeps its own database
		$app->uses('clientdb_conflicts');
		$data = $app->clientdb_conflicts->apply($data);
		if($data === false) return;

		// skip processing if database was and is inactive
		if($data['new']['active'] == 'n' && $data['old']['active'] == 'n') {
			return;
		}

		$postgres_reload = false;

		// Database name changed
		if($data['new']['database_name'] != $data['old']['database_name']) {
			$this->pg_terminate_sessions($data['old']['database_name']);

			// Rename database
			$sql = 'ALTER DATABASE '.$this->pg_ident($data['old']['database_name']).' RENAME TO '.$this->pg_ident($data['new']['database_name']).';';
			if(!in_array(strtolower($data['new']['database_name']), $this->denylist_database) && $this->pg_query($sql)) {
				$app->log('PostgreSQL rename DB: ' . $sql, LOGLEVEL_DEBUG);
			} else {
				$app->log('Database ' . $data['old']['database_name'] . ' was not renamed to ' . $data['new']['database_name'] . ', the record keeps the old name.', LOGLEVEL_WARN);
				$app->db->query('UPDATE `web_database` SET `database_name` = ? WHERE `database_id` = ? AND `server_id` = ?', $data['old']['database_name'], $data['new']['database_id'], $data['new']['server_id']);
				$app->uses('clientdb_conflicts');
				$app->clientdb_conflicts->add($data['new']['database_id'], $data['new']['database_name'], $data['old']['database_name']);
				return;
			}
		}


		// RO user has been changed
		if($data['new']['database_ro_user_id'] != $data['old']['database_ro_user_id']) {
			// Remove old ro user, if there is one
			$db_ro_user = $app->db->queryOneRecord('SELECT * FROM `web_database_user` WHERE `database_user_id` = ?', $data['old']['database_ro_user_id']);
			if(!empty($db_ro_user)) $this->deleteDBUser($data['new'], $db_ro_user);
			if($data['new']['database_ro_user_id'] > 0) {
				$host_list = $this->getHostList($data['new']);
				$db_ro_user = $app->db->queryOneRecord('SELECT * FROM `web_database_user` WHERE `database_user_id` = ?', $data['new']['database_ro_user_id']);
				$this->createDBUser($data['new']['database_name'],$db_ro_user,$host_list,'r');
			}
			$postgres_reload = true;
		}

		// RW user has been changed
		if($data['new']['database_user_id'] != $data['old']['database_user_id']) {

			// create new user first
			$host_list = $this->getHostList($data['new']);
			$db_user = $app->db->queryOneRecord('SELECT * FROM `web_database_user` WHERE `database_user_id` = ?', $data['new']['database_user_id']);
			$old_db_user = $app->db->queryOneRecord('SELECT * FROM `web_database_user` WHERE `database_user_id` = ?', $data['old']['database_user_id']);
			if($this->createDBUser($data['new']['database_name'],$db_user,$host_list,'rw')) {
				// Assign the tables, views and sequences of the old user in this database to the new user
				$old_owner = $this->pg_ident($old_db_user['database_user']);
				$sql = 'REASSIGN OWNED BY '.$old_owner.' TO '.$this->pg_ident($db_user['database_user']).';';
				//* REASSIGN OWNED also moves the other databases of the old user, they get their owner back
				$result = pg_query_params($this->link, 'SELECT datname FROM pg_database WHERE datdba = (SELECT oid FROM pg_roles WHERE rolname = $1) AND datname <> $2', array(strtolower($old_db_user['database_user']), strtolower($data['new']['database_name'])));
				$other_databases = $result ? pg_fetch_all_columns($result) : false;
				$link = $this->pg_connect_database($data['new']['database_name']);
				if($other_databases !== false && $link && @pg_query($link, $sql)) {
					foreach($other_databases as $other_database) {
						if(!$this->pg_query('ALTER DATABASE '.$this->pg_ident($other_database).' OWNER TO '.$old_owner.';')) $app->log('PostgreSQL: unable to give database ' . $other_database . ' back to ' . $old_db_user['database_user'], LOGLEVEL_WARN);
					}
					$app->log('PostgreSQL reassigning data: ' . $sql, LOGLEVEL_DEBUG);
				} else {
					$app->log('PostgreSQL reassigning data in database ' . $data['new']['database_name'] . ' failed' . ($link ? ': ' . pg_last_error($link) : ''), LOGLEVEL_WARN);
				}
				if($link) pg_close($link);

				// Remove old user
				$this->deleteDBUser($data['new'], $old_db_user);

				//* the read-only user reads the tables of the new owner
				$db_ro_user = $app->db->queryOneRecord('SELECT * FROM `web_database_user` WHERE `database_user_id` = ?', $data['new']['database_ro_user_id']);
				if(!empty($db_ro_user)) $this->grantReadOnly($data['new']['database_name'], $db_ro_user['database_user']);
			}
			$postgres_reload = true;
		}

		// Database has been activated
		if($data['new']['active'] == 'y' && $data['old']['active'] == 'n') {
			if($data['new']['active'] == 'y') {
				$db_user = $app->db->queryOneRecord('SELECT * FROM `web_database_user` WHERE `database_user_id` = ?', $data['new']['database_user_id']);
				$db_ro_user = $app->db->queryOneRecord('SELECT * FROM `web_database_user` WHERE `database_user_id` = ?', $data['new']['database_ro_user_id']);
				$host_list = $this->getHostList($data['new']);

				$this->createDBUser($data['new']['database_name'],$db_user,$host_list,'rw');
				if(!empty($db_ro_user)) $this->createDBUser($data['new']['database_name'],$db_ro_user,$host_list,'r');
			}

			$postgres_reload = true;
		}

		// Database has been deactivated
		if($data['new']['active'] == 'n' && $data['old']['active'] == 'y') {
			// Get record for db and ro user
			$db_user = $app->db->queryOneRecord('SELECT * FROM `web_database_user` WHERE `database_user_id` = ?', $data['new']['database_user_id']);
			$db_ro_user = $app->db->queryOneRecord('SELECT * FROM `web_database_user` WHERE `database_user_id` = ?', $data['new']['database_ro_user_id']);

			// Delete database user
			if(!empty($db_user)) $this->deleteDBUser($data['new'], $db_user);
			if(!empty($db_ro_user)) $this->deleteDBUser($data['new'], $db_ro_user);
			$this->pg_terminate_sessions($data['new']['database_name']);
			$postgres_reload = true;
		}


		// hosts list has been changed or database has been changed so we must update pg_hba.conf
		if($data['new']['remote_access'] != $data['old']['remote_access'] ||
		   $data['new']['remote_ips'] != $data['old']['remote_ips'] ||
		   $data['new']['database_name'] != $data['old']['database_name']) {

			$host_list = $this->getHostList($data['new']);

			$db_user = $app->db->queryOneRecord('SELECT * FROM `web_database_user` WHERE `database_user_id` = ?', $data['new']['database_user_id']);
			$db_ro_user = $app->db->queryOneRecord('SELECT * FROM `web_database_user` WHERE `database_user_id` = ?', $data['new']['database_ro_user_id']);

			$this->pg_hba_user_del($db_user['database_user'],$data['new']['database_name']);
			if(!empty($db_ro_user)) $this->pg_hba_user_del($db_ro_user['database_user'],$data['new']['database_name']);
			if($data['new']['database_name'] != $data['old']['database_name']) {
				$this->pg_hba_user_del($db_user['database_user'],$data['old']['database_name']);
				if(!empty($db_ro_user)) $this->pg_hba_user_del($db_ro_user['database_user'],$data['old']['database_name']);
			}

			// Configure hosts for the user
			if(is_array($host_list)) {
				foreach($host_list as $host) {
					$this->pg_hba_user_add($db_user['database_user'],$data['new']['database_name'],$host);
					if(!empty($db_ro_user)) $this->pg_hba_user_add($db_ro_user['database_user'],$data['new']['database_name'],$host);
				}
			}

			$postgres_reload = true;
		}

		// Reload postgres
		if($postgres_reload) {
			$this->pg_reload_service();
		}
	}

	function dbDelete($event_name, $data) {
		global $app;

		if($data['old']['type'] != 'postgresql') {
			return;
		}

		//* a record whose name was refused on this server keeps its own database
		$app->uses('clientdb_conflicts');
		$data = $app->clientdb_conflicts->apply($data);
		if($data === false) return;

		// Delete the PostgreSQL database
		$this->deleteDatabase($data['old']);

		// Get record for db and ro user
		$db_user = $app->db->queryOneRecord('SELECT * FROM `web_database_user` WHERE `database_user_id` = ?', $data['old']['database_user_id']);
		$db_ro_user = $app->db->queryOneRecord('SELECT * FROM `web_database_user` WHERE `database_user_id` = ?', $data['old']['database_ro_user_id']);

		// Delete database user
		if(!empty($db_user)) $this->deleteDBUser($data['old'], $db_user);
		if(!empty($db_ro_user)) $this->deleteDBUser($data['old'], $db_ro_user);

		// Reload postgres
		$this->pg_reload_service();
		
	}

	function dbUserUpdate($event_name, $data) {
		global $app, $conf;

		// nothing to do when username and password are the same. No need to check postgresql password since it is always in sync with database_password
		if($data['old']['database_user'] == $data['new']['database_user'] && ($data['old']['database_password'] == $data['new']['database_password'] || $data['new']['database_password'] == '')) {
			return;
		}

		if(in_array(strtolower($data['old']['database_user']), $this->denylist_user) || in_array(strtolower($data['new']['database_user']), $this->denylist_user)) {
			$app->log('Refuse to change user ' . $data['old']['database_user'], LOGLEVEL_WARN);
			return;
		}

		// get all databases this user was active for
		$user_id = intval($data['old']['database_user_id']);
		$db_list = $app->db->queryAllRecords('SELECT `remote_access`, `remote_ips` FROM `web_database` WHERE (`database_user_id` = ? OR database_ro_user_id = ?) AND `type` = "postgresql"', $user_id, $user_id);
		// nothing to do on this server for this db user
		if(empty($db_list)) {
			return;
		}

		//* old or new password, the remote API writes each change twice
		if($this->isForeignRole($data['old']['database_user'], $data['old'], $data['new'])) {
			return;
		}

		//* a role with the new name exists already, the user keeps its old name
		if($data['new']['database_user'] != $data['old']['database_user'] && $this->isForeignRole($data['new']['database_user'], $data['old'], $data['new'])) {
			$app->log('Database user ' . $data['new']['database_user'] . ' exists already, ' . $data['old']['database_user'] . ' keeps its name.', LOGLEVEL_WARN);
			$app->db->query('UPDATE `web_database_user` SET `database_user` = ? WHERE `database_user_id` = ?', $data['old']['database_user'], $data['old']['database_user_id']);
			$data['new']['database_user'] = $data['old']['database_user'];
		}

		// Update the password
		if($data['old']['database_password'] != $data['new']['database_password']) {
			$sql = 'ALTER ROLE '.$this->pg_ident($data['old']['database_user']).' WITH ENCRYPTED PASSWORD '.$this->pg_escape_string($data['new']['database_password_postgres']).';';
			if($this->pg_query($sql)) {
				$app->log('PostgreSQL user password changed: ' . $data['old']['database_user'], LOGLEVEL_DEBUG);
			} else {
				$app->log('PostgreSQL user password changed ' . $this->psql_error, LOGLEVEL_WARN);
			}
		}

		// update the username
		if($data['old']['database_user'] != $data['new']['database_user']) {
			$sql = 'ALTER ROLE '.$this->pg_ident($data['old']['database_user']).' RENAME TO '.$this->pg_ident($data['new']['database_user']).';';
			if($this->pg_query($sql)) {
				$app->log('PostgreSQL username changed: ' . $sql, LOGLEVEL_DEBUG);
			} else {
				//* the role keeps its old name, so pg_hba.conf keeps the lines of the old name
				$app->log('PostgreSQL username not changed: ' . $data['old']['database_user'] . ' ' . ($this->link ? pg_last_error($this->link) : ''), LOGLEVEL_WARN);
				return;
			}
			// get database name
			$databases = $app->db->queryAllRecords("SELECT * FROM `web_database` WHERE (`database_user_id` = ? OR `database_ro_user_id` = ?) AND `type` = 'postgresql' AND `server_id` = ?", $data['new']['database_user_id'], $data['new']['database_user_id'], $conf['server_id']);
			if(is_array($databases)) {
				foreach($databases as $database) {
					$this->pg_hba_user_del($data['old']['database_user'],$database['database_name']);
					$host_list = $this->getHostList($database);
					// Configure hosts for the user
					if(is_array($host_list)) {
						foreach($host_list as $host) {
							$this->pg_hba_user_add($data['new']['database_user'],$database['database_name'],$host);
						}
					}
				}
			}

			// Reload postgres
			$this->pg_reload_service();
		}
		
	}

	/**
	 * Creates a PostgreSQL database
	 *
	 * @param array $record
	 * @return bool
	 */
	private function createDatabase($record) {
		global $app;

		if(in_array(strtolower($record['database_name']), $this->denylist_database)) {
			$app->log('Refuse to create database ' . $record['database_name'], LOGLEVEL_WARN);
			return false;
		}

		if(!$this->pg_connect()) return false;

		// Charset for the new table
		$query_charset_table = '';
		/*
		if($record['database_charset'] != '') {
			if($record['database_charset'] == 'utf8mb4') $record['database_charset'] = 'utf8';
			$query_charset_table = "  WITH ENCODING " . $this->pg_escape_string(strtoupper($record['database_charset']))."";
		} else {
			$query_charset_table = '';
		}
		*/

		//* Create the new database
		$sql = 'CREATE DATABASE ' . $this->pg_ident($record['database_name']) . $query_charset_table.';';
		if($this->pg_query($sql)) {
			$app->log('Created PostgreSQL database: ' . $sql, LOGLEVEL_DEBUG);
			//* only the owner and the roles granted by ISPConfig connect to it
			if(!$this->pg_query('REVOKE CONNECT ON DATABASE ' . $this->pg_ident($record['database_name']) . ' FROM PUBLIC;')) {
				$app->log('Unable to revoke the connect privilege of PUBLIC on the database: ' . $this->psql_error, LOGLEVEL_WARN);
			}
			return true;
		} else {
			$app->log('Unable to create the database: ' . $this->psql_error, LOGLEVEL_WARN);
			return false;
		}
	}

	/**
	 * Drops a PostgeSQL database
	 *
	 * @param array $record
	 * @return bool
	 */
	private function deleteDatabase($record) {
		global $app;

		if(in_array(strtolower($record['database_name']), $this->denylist_database)) {
			$app->log('Refuse to delete database ' . $record['database_name'], LOGLEVEL_WARN);
			return false;
		}

		$sql = 'DROP DATABASE IF EXISTS ' . $this->pg_ident($record['database_name']) . ' WITH (FORCE);';
		if($this->pg_query($sql)) {
			$app->log('Dropping PostgreSQL database: ' . $sql, LOGLEVEL_DEBUG);
			return true;
		} else {
			$app->log('Error while dropping PostgreSQL database: ' . $record['database_name'] . ' ' . $this->psql_error, LOGLEVEL_WARN);
			return false;
		}
	}


	function createDBUser($database, $db_user, $host_list, $mode) {
		global $app;

		if(in_array(strtolower($db_user['database_user']), $this->denylist_user)) {
			$app->log('Refuse to set password for user ' . $db_user['database_user'], LOGLEVEL_WARN);
			return false;
		}
		if(in_array(strtolower($database), $this->denylist_database)) {
			$app->log('Refuse to grant user ' . $db_user['database_user'] . ' on database ' . $database, LOGLEVEL_WARN);
			return false;
		}

		$username = $db_user['database_user'];
		$password = !empty($db_user['database_password_postgres']) ? $db_user['database_password_postgres'] : '';

		// Create the user, if it does not exist
		if(!$this->pg_connect()) return false;
		$result = pg_query_params($this->link, 'SELECT 1 FROM pg_roles WHERE rolname = $1', array(strtolower($username)));
		if($result === false) {
			$app->log('Unable to look up PostgreSQL user: ' . $username . ' --- ' . pg_last_error($this->link), LOGLEVEL_WARN);
			return false;
		}
		if(pg_num_rows($result) == 0) {
			if($this->pg_query('CREATE ROLE '.$this->pg_ident($username).' WITH LOGIN ENCRYPTED PASSWORD '.$this->pg_escape_string($password))) {
				$app->log('Created PostgreSQL user: ' . $username, LOGLEVEL_DEBUG);
			} else {
				$app->log('Unable to create PostgreSQL user: ' . $username . ' --- ' . pg_last_error($this->link), LOGLEVEL_WARN);
				return false;
			}
		} elseif($this->isForeignRole($username, $db_user)) {
			return false;
		} elseif(!$this->pg_query('ALTER ROLE '.$this->pg_ident($username).' LOGIN;')) {
			//* a role of a deactivated database has no login
			$app->log('Unable to allow the login of PostgreSQL user: ' . $username . ' --- ' . pg_last_error($this->link), LOGLEVEL_WARN);
		}

		// Grant permissions
		$sql = 'GRANT CONNECT ON DATABASE '.$this->pg_ident($database).' TO '.$this->pg_ident($username).';';
		if($this->pg_query($sql)) {
			$app->log('Created PostgreSQL user: ' . $sql, LOGLEVEL_DEBUG);
		} else {
			$app->log('Unable to create PostgreSQL user: '.$sql. ' --- ' . $this->psql_error, LOGLEVEL_WARN);
			return false;
		}

		if($mode == 'r') {
			if(!$this->grantReadOnly($database, $username)) return false;
		} else {
			$sql = 'ALTER DATABASE '.$this->pg_ident($database).' OWNER TO '.$this->pg_ident($username).';';
			if($this->pg_query($sql)) {
				$app->log('Created PostgreSQL user: ' . $sql, LOGLEVEL_DEBUG);
			} else {
				$app->log('Unable to create PostgreSQL user: '.$sql. ' --- ' . $this->psql_error, LOGLEVEL_WARN);
				return false;
			}
		}

		// Configure hosts for the user
		if(is_array($host_list)) {
			foreach($host_list as $host) {
				$this->pg_hba_user_add($username,$database,$host);
			}
		}
		return true;
	}

	/* Read access to the tables, views and sequences of this database, also to those its owner creates later */
	private function grantReadOnly($database, $username) {
		global $app;

		if(!$this->pg_connect()) return false;
		//* older versions granted read access to all databases
		@pg_query($this->link, 'REVOKE pg_read_all_data FROM '.$this->pg_ident($username).';');
		$result = pg_query_params($this->link, 'SELECT pg_get_userbyid(datdba) FROM pg_database WHERE datname = $1', array(strtolower($database)));
		if(!$result || pg_num_rows($result) == 0) return false;
		$owner = pg_escape_identifier($this->link, pg_fetch_result($result, 0, 0));
		$user = $this->pg_ident($username);

		$link = $this->pg_connect_database($database);
		if(!$link) {
			$app->log('PostgreSQL: unable to connect to database ' . $database . ' to grant read access to ' . $username, LOGLEVEL_WARN);
			return false;
		}
		$sql = '';
		$result = pg_query($link, "SELECT nspname FROM pg_namespace WHERE nspname NOT LIKE 'pg\\_%' AND nspname <> 'information_schema'");
		while($result && $row = pg_fetch_assoc($result)) {
			$schema = pg_escape_identifier($link, $row['nspname']);
			$sql .= 'GRANT USAGE ON SCHEMA '.$schema.' TO '.$user.'; GRANT SELECT ON ALL TABLES IN SCHEMA '.$schema.' TO '.$user.'; GRANT SELECT ON ALL SEQUENCES IN SCHEMA '.$schema.' TO '.$user.'; ';
		}
		$sql .= 'ALTER DEFAULT PRIVILEGES FOR ROLE '.$owner.' GRANT USAGE ON SCHEMAS TO '.$user.'; ALTER DEFAULT PRIVILEGES FOR ROLE '.$owner.' GRANT SELECT ON TABLES TO '.$user.'; ALTER DEFAULT PRIVILEGES FOR ROLE '.$owner.' GRANT SELECT ON SEQUENCES TO '.$user.';';
		$ok = (bool)@pg_query($link, $sql);
		if(!$ok) $app->log('PostgreSQL: unable to grant read access on database ' . $database . ' to ' . $username . ': ' . pg_last_error($link), LOGLEVEL_WARN);
		pg_close($link);
		return $ok;
	}

	/* A separate connection to a client database, for statements that work on the objects of the current database */
	private function pg_connect_database($database) {
		return @pg_connect("host=".$this->clientdb_host." dbname='".addcslashes(strtolower($database), "'\\")."' user=".$this->clientdb_user." password=".$this->clientdb_password);
	}

	/* An existing role without a password hash of the given user records was not created by ISPConfig (a mirror may share the database server) */
	private function isForeignRole($name, ...$records) {
		global $app, $conf;

		$hashes = array();
		foreach($records as $record) $hashes[] = (string)($record['database_password_postgres'] ?? '');
		$hashes = array_filter($hashes, 'strlen');
		if($conf['mirror_server_id'] > 0 || empty($hashes) || !$this->pg_connect()) return false;
		$result = pg_query_params($this->link, 'SELECT rolpassword FROM pg_authid WHERE rolname = $1', array(strtolower($name)));
		if($result === false || pg_num_rows($result) == 0 || in_array((string)pg_fetch_result($result, 0, 0), $hashes, true)) return false;
		$app->log('Database user ' . $name . ' exists already with another password, it is not changed.', LOGLEVEL_WARN);
		return true;
	}

	/* Ends the open sessions on the database */
	private function pg_terminate_sessions($database) {
		global $app;

		$sql = 'SELECT pg_terminate_backend(pg_stat_activity.pid)
		FROM pg_stat_activity
		WHERE pg_stat_activity.datname = '.$this->pg_escape_string(strtolower($database)).'
		AND pid <> pg_backend_pid();';
		if($this->pg_query($sql)) {
			$app->log('PostgreSQL terminate connections: ' . $sql, LOGLEVEL_DEBUG);
		} else {
			$app->log('PostgreSQL terminate connections failed: ' . pg_last_error($this->link), LOGLEVEL_WARN);
		}
	}

	function deleteDBUser($db_rec, $db_user) {
		global $app;

		if(in_array(strtolower($db_user['database_user']), $this->denylist_user)) {
			$app->log('Refuse to drop user ' . $db_user['database_user'], LOGLEVEL_WARN);
			return false;
		}

		if(!is_array($db_rec) || !is_array($db_user)) {
			$app->log('PostgreSQL DB or user record is not an array.', LOGLEVEL_DEBUG);
			return false;
		}

		if(!$this->pg_connect()) return false;

		$username = $db_user['database_user'];
		$database = $db_rec['database_name'];

		// Delete user if no other active database is using it
		$sql = "SELECT * FROM `web_database` WHERE (`database_user_id` = ? OR `database_ro_user_id` = ?) AND `type` = 'postgresql' AND `database_id` != ? AND `active` = 'y'";
		$tmp = $app->db->queryAllRecords($sql,$db_user['database_user_id'],$db_user['database_user_id'],$db_rec['database_id']);
		if(empty($tmp)) {
			$sql = 'DROP USER IF EXISTS '.$this->pg_ident($username).';';
			if(@$this->pg_query($sql)) {
				$app->log('Drop PostgreSQL user: ' . $sql, LOGLEVEL_DEBUG);
			} elseif(!$this->isForeignRole($username, $db_user) && $this->pg_query('ALTER ROLE '.$this->pg_ident($username).' NOLOGIN;')) {
				//* the role still owns or has rights on a database, it keeps them without login until the database is active again
				$app->log('PostgreSQL user ' . $username . ' kept without login', LOGLEVEL_DEBUG);
			} else {
				$app->log('Unable to drop PostgreSQL user: '.$sql. ' --- ' . pg_last_error($this->link), LOGLEVEL_WARN);
			}
		}


		// Delete user permissions in pg_hba.conf
		$this->pg_hba_user_del($username,$database);
	}

	/**
	 * Get list of hosts that this database is accessible from.
	 *
	 * @param array $db_record
	 * @return array
	 */
	private function getHostList($db_record) {
		global $app;

		$host_list = [];
		if($db_record['remote_access'] == 'y') {
			$remote_ips = array_filter(array_map('trim', explode(',', $db_record['remote_ips'] ?: '')), 'strlen');
			foreach($remote_ips as $ip) {
				$host = $this->getHbaAddress($ip);
				if($host === false) {
					$app->log('PostgreSQL clientdb: ignoring invalid remote access IP "'.$ip.'", expected an IP address or CIDR subnet.', LOGLEVEL_WARN);
					continue;
				}
				$host_list[] = $host;
			}
			// Only open up the database when no restriction was requested at all. Falling
			// back to "any host" because every entry was rejected would silently expose it.
			if(empty($remote_ips)) {
				$host_list[] = '0.0.0.0/0';
				$host_list[] = '::/0';
			}
		}
		$host_list[] = '127.0.0.1/32';
		$host_list[] = '::1/128';
		$host_list = array_values(array_unique($host_list));
		sort($host_list);

		return $host_list;
	}


	/**
	 * Convert a host entry into the address format expected by pg_hba.conf.
	 *
	 * pg_hba.conf rejects a bare IP address, so a single host gets the
	 * matching full-length netmask appended.
	 *
	 * @param string $ip
	 * @return string|false
	 */
	private function getHbaAddress($ip) {
		$ip = trim($ip);
		$prefix = '';
		if(strpos($ip, '/') !== false) {
			list($ip, $prefix) = explode('/', $ip, 2);
		}

		$ip = filter_var($ip, FILTER_VALIDATE_IP);
		if($ip === false) return false;

		$max_prefix = (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false) ? 32 : 128;
		if($prefix === '') {
			$prefix = $max_prefix;
		} elseif(!preg_match('/^\d+$/', $prefix) || intval($prefix) > $max_prefix) {
			return false;
		}

		return $ip . '/' . intval($prefix);
	}


	/**
	 * Get host list of all other databases of the user.
	 *
	 * @param int $database_id
	 * @param int $user_id
	 * @return array
	 */
	private function getOtherHostList($database_id, $user_id) {
		global $app;

		$db_user_host_list = [];
		$other_user_databases = $app->db->queryAllRecords("SELECT `remote_access`, `remote_ips` FROM web_database WHERE (database_user_id = ? OR database_ro_user_id = ?) AND active = 'y' AND database_id != ?",
			$user_id, $user_id, $database_id);
		foreach($other_user_databases as $record) {
			$db_user_host_list = array_merge($db_user_host_list, $this->getHostList($record));
		}

		return array_values(array_unique($db_user_host_list));
	}

	private function pg_connect() {
		global $app;

		if($this->link) {
			return true;
		} else {

			if(!function_exists('pg_connect')) {
				$app->log('PostgreSQL functions in PHP missing. Please install PHP postgresql extension.', LOGLEVEL_WARN);
				return false;
			}
			
			$clientdb_host = '';
			$clientdb_user = '';
			$clientdb_password = '';

			// Check if we have a ISPConfig postgres config file
			if(!file_exists(ISPC_LIB_PATH . '/postgresql_clientdb.conf')) {
				// Create a new ispconfig posgres users and config file
				$clientdb_host = 'localhost';
				$clientdb_user = 'ispconfig';
				$clientdb_password = $this->generatePassword();

				$config_file_content = '<?php

$clientdb_host                  = \'localhost\';
$clientdb_user                  = \'ispconfig\';
$clientdb_password              = \''.$clientdb_password.'\';
';
				//* An existing ispconfig role gets the new password
				$role_exists = $this->psql("SELECT 'ispconfig_role_exists' FROM pg_roles WHERE rolname = 'ispconfig';");
				if($role_exists === false || $this->psql((strpos($role_exists, 'ispconfig_role_exists') !== false ? 'ALTER' : 'CREATE')." ROLE ispconfig WITH SUPERUSER CREATEDB CREATEROLE LOGIN PASSWORD '$clientdb_password';") === false) {
					$app->log('Unable to create or update the PostgreSQL role ispconfig.', LOGLEVEL_WARN);
					return false;
				}

				//* Only root reads the file, the mode is set before the password is written
				touch(ISPC_LIB_PATH . '/postgresql_clientdb.conf');
				chmod(ISPC_LIB_PATH . '/postgresql_clientdb.conf',0600);
				file_put_contents(ISPC_LIB_PATH . '/postgresql_clientdb.conf',$config_file_content);

				$pg_hba_path = $this->get_pg_hba_path();
				if($pg_hba_path && !preg_match('/^\s*local\s+all\s+ispconfig\s/m', (string)@file_get_contents($pg_hba_path))) {
					$config = "\nlocal   all             ispconfig                               scram-sha-256\nhost    all             ispconfig          127.0.0.1/32         scram-sha-256\nhost    all             ispconfig          ::1/128              scram-sha-256";
					file_put_contents($pg_hba_path,$config,FILE_APPEND);
				}

				$this->pg_reload_service();

			} else {
				if(!include ISPC_LIB_PATH . '/postgresql_clientdb.conf') {
					$app->log('Unable to open' . ISPC_LIB_PATH . '/postgresql_clientdb.conf', LOGLEVEL_WARN);
					return false;
				}
			}

			$this->clientdb_host = $clientdb_host;
			$this->clientdb_user = $clientdb_user;
			$this->clientdb_password = $clientdb_password;
			
			$this->link = pg_connect("host=".$this->clientdb_host." dbname=postgres user=".$this->clientdb_user." password=".$this->clientdb_password);
			
			if(!$this->link) {
				$app->log("PostgreSQL Login failed.", LOGLEVEL_WARN);
				return false;
			} else {
				// Check Postgres version
				if($this->pg_version_check()) {
					return true;
				} else {
					$app->log("Minimum PostgreSQL version is: ".$this->pg_min_version, LOGLEVEL_WARN);
					$this->pg_disconnect();
					return false;
				}
			}
		}
	}
	
	private function pg_escape_string($string) {
		if(!$this->pg_connect()) return false;
		return pg_escape_literal($this->link,$string);
	}

	// Quotes a database or role name in lower case, as PostgreSQL stores unquoted names
	private function pg_ident($name) {
		if(!$this->pg_connect()) return false;
		return pg_escape_identifier($this->link, strtolower((string)$name));
	}

	private function pg_query($sql) {
		if(!$this->pg_connect()) return false;
		return pg_query($this->link,$sql);
	}

	private function pg_query_one_record($sql) {
		$result = $this->pg_query($sql);
		return pg_fetch_array($result, NULL, PGSQL_ASSOC);
	}

	private function pg_disconnect() {
		if ($this->link) {
			pg_close($this->link);
			$this->link = null;
		}
	}

	private function generatePassword($length = 16) {
		// Define character sets
		$lowercase = 'abcdefghijklmnopqrstuvwxyz';
		$uppercase = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
		$digits = '0123456789';
		$specialChars = '!@#$%^&*()_-+=<>?{}[]|';
	
		// Ensure the password contains at least one character from each set
		$password = '';
		$password .= $lowercase[random_int(0, strlen($lowercase) - 1)];
		$password .= $uppercase[random_int(0, strlen($uppercase) - 1)];
		$password .= $digits[random_int(0, strlen($digits) - 1)];
		$password .= $specialChars[random_int(0, strlen($specialChars) - 1)];
	
		// Create a pool of all characters and add more to meet the required length
		$allChars = $lowercase . $uppercase . $digits . $specialChars;
		for ($i = 4; $i < $length; $i++) {
			$password .= $allChars[random_int(0, strlen($allChars) - 1)];
		}
	
		// Shuffle the password to randomize the order of characters
		return str_shuffle($password);
	}

	// Run postgres sql commands via command_line as postgres user
	private function psql($query) {
		global $app;

		// The query is passed on stdin, so it does not show up in the process list or the sudo log
		$output = $app->system->pipe_exec('sudo -u postgres psql -v ON_ERROR_STOP=1 2>&1', $query, $returnVar);

		// Check if the execution was successful
		if ($output === false || $returnVar !== 0) {
			// If there was an error, return false and the error message
			$this->psql_error = trim((string)$output);
			return false;
		}

		// Return the output if the query executed successfully
		return trim($output);
	}

	//* The pg_hba.conf of the running server, as configured in PostgreSQL
	private function get_pg_hba_path() {
		global $app;

		if($this->pg_hba_path === null) {
			$output = $this->psql("SELECT 'ispconfig_hba_file=' || setting FROM pg_settings WHERE name = 'hba_file';");
			if($output === false || !preg_match('/^\s*ispconfig_hba_file=(.+?)\s*$/m', $output, $matches)) {
				$app->log('PostgreSQL: unable to get the path of pg_hba.conf: '.$this->psql_error, LOGLEVEL_WARN);
				return false;
			}
			$this->pg_hba_path = $matches[1];
		}
		return $this->pg_hba_path;
	}

	private function pg_hba_user_del ($username,$database = '',$host = '') {
		$file_path = $this->get_pg_hba_path();
		if(!empty($file_path)) {
			$lines = explode("\n",file_get_contents($file_path));
			$out_array = [];
			$regex = '/^(local|host)\s+(\S+)\s+(\S+)(\s+(\S+\/\d+|\S+))?\s+(peer|scram-sha-256)$/';
			foreach($lines as $line) {
				$line = trim($line);
				if(!empty($line) && substr($line,0,1) != '#') {
					if(preg_match($regex,$line,$match)) {
						list($full_match, $m_connection_type, $m_database, $m_username, $m_host, $m_auth_method) = $match;
						$m_connection_type = trim($m_connection_type);
						$m_host = trim($m_host);
						$m_auth_method = trim($m_auth_method);
						$user_match = $this->pg_hba_field_matches($m_username, $username);
						$database_match = $this->pg_hba_field_matches($m_database, $database);
						if($database == '' && $host == '') {
							if($user_match) continue;
						} elseif ($database != '' && $host == '') {
							if($user_match && $database_match) continue;
						} else {
							if($user_match && $database_match && $m_host == $host) continue;
						}
					}
				}
				$out_array[] = $line;
			}
			file_put_contents($file_path,implode("\n",$out_array));
		}
	}

	//* A quoted field of pg_hba.conf is a name, an unquoted keyword such as all is not
	private function pg_hba_field_matches($field, $name) {
		$quoted = strlen($field) > 1 && $field[0] == '"' && substr($field, -1) == '"';
		if(!$quoted && in_array(strtolower($field), array('all', 'sameuser', 'samerole', 'samegroup', 'replication'), true)) return false;
		return in_array(trim($field, '"'), array($name, strtolower($name)), true);
	}

	private function pg_hba_user_add ($username,$database,$host) {
		global $app;

		$username = strtolower($username);
		$database = strtolower($database);
		if(!preg_match('/^[a-z0-9_-]+$/', $username) || !preg_match('/^[a-z0-9_-]+$/', $database)) {
			$app->log('PostgreSQL: invalid user or database name, not added to pg_hba.conf: '.$username.' / '.$database, LOGLEVEL_WARN);
			return;
		}
		$file_path = $this->get_pg_hba_path();
		if(!empty($file_path)) {
			
			if($host == 'local') {
				$config = "local    \"$database\"             \"$username\"                   scram-sha-256";
			} else {
				$config = "host    \"$database\"             \"$username\"          $host         scram-sha-256";
			}
			$lines = explode("\n",file_get_contents($file_path));
			$lines[] = $config;
			file_put_contents($file_path,implode("\n",$lines));
		}
	}

	private function pg_reload_service() {
		global $app;

		if($this->psql('SELECT pg_reload_conf();') === false) {
			$app->log('PostgreSQL: unable to reload the configuration: '.$this->psql_error, LOGLEVEL_WARN);
			return false;
		}
		return true;
	}

	private function pg_version_check() {
		$rec = $this->pg_query_one_record("SELECT current_setting('server_version');");
		if(is_array($rec)) {
			$version = $rec['current_setting'];
			$version = explode(' ',$version);
			if(version_compare($version[0],$this->pg_min_version) >= 0) {
				return true;
			} else {
				return false;
			}
		} else {
			return false;
		}


	}


} // end class
