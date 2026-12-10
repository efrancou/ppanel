<?php

/*
Copyright (c) 2007, Till Brehm, projektfarm Gmbh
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

class shelluser_jailkit_plugin {

	//* $plugin_name and $class_name have to be the same then the name of this class
	var $plugin_name = 'shelluser_jailkit_plugin';
	var $class_name = 'shelluser_jailkit_plugin';
	var $min_uid = 499;
	var $data = array();
	var $jailkit_config = array();
	var $web = array();

	//* This function is called during ispconfig installation to determine
	//  if a symlink shall be created for this plugin.
	function onInstall() {
		global $conf;

		if($conf['services']['web'] == true) {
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

		$app->plugins->registerEvent('shell_user_insert', $this->plugin_name, 'insert');
		$app->plugins->registerEvent('shell_user_update', $this->plugin_name, 'update');
		$app->plugins->registerEvent('shell_user_delete', $this->plugin_name, 'delete');


	}

	//* This function is called, when a shell user is inserted in the database
	function insert($event_name, $data) {
		global $app, $conf;

		$app->uses('system,getconf');

		$security_config = $app->getconf->get_security_config('permissions');
		if($security_config['allow_shell_user'] != 'yes') {
			$app->log('Shell user plugin disabled by security settings.',LOGLEVEL_WARN);
			return false;
		}


		$web = $app->db->queryOneRecord("SELECT web_domain.*, server_php.php_cli_binary, server_php.php_jk_section
		FROM web_domain
			LEFT JOIN server_php ON web_domain.server_php_id = server_php.server_php_id
		WHERE web_domain.domain_id = ?", $data["new"]["parent_domain_id"]);

		$this->web = $web;

		if(!is_array($web)) {
			$app->log('Shell user '.$data['new']['username'].' not processed, the website does not exist.', LOGLEVEL_WARN);
			return false;
		}

		if(!$app->system->is_allowed_user($data['new']['username'], false, false)
			|| !$app->system->is_allowed_user($data['new']['puser'], true, true)
			|| !$app->system->is_allowed_group($data['new']['pgroup'], true, true)) {
			$app->log('Shell user must not be root or in group root.',LOGLEVEL_WARN);
			return false;
		}

		if(is_file($data['new']['dir']) || is_link($data['new']['dir'])) {
			$app->log('Shell user dir must not be existing file or symlink.', LOGLEVEL_WARN);
			return false;
		} elseif(!$app->system->is_allowed_path($data['new']['dir'])) {
			$app->log('Shell user dir is not an allowed path: ' . $data['new']['dir'], LOGLEVEL_WARN);
			return false;
		}


		if($app->system->is_user($data['new']['puser'])) {

			// Get the UID of the parent user
			$uid = intval($app->system->getuid($data['new']['puser']));
			if($uid > $this->min_uid) {

				if($app->system->is_user($data['new']['username'])) {

					/**
					* Setup Jailkit Chroot System If Enabled
					*/

					if($data['new']['chroot'] == "jailkit")
					{

						// load the server configuration options
						$app->uses("getconf");
						$this->data = $data;
						$this->jailkit_config = $app->getconf->get_server_config($conf["server_id"], 'jailkit');

						foreach(array('jailkit_chroot_app_sections', 'jailkit_chroot_app_programs') as $section) {
							// Replace and don't inherit the server's Jailkit config
							if(isset($web[$section]) && $web[$section] != '' ) {
								$this->jailkit_config[$section] = $web[$section];
							}
							// Add selected PHP version to the jailkit chroot
							if($section == 'jailkit_chroot_app_sections') {
								if(isset($web['php_jk_section']) && $web['php_jk_section'] != '' ) {
									if(is_array($this->jailkit_config['jailkit_chroot_app_sections'])) {
										$this->jailkit_config['jailkit_chroot_app_sections'] = implode(' ', $this->jailkit_config['jailkit_chroot_app_sections']);
									}

									$this->jailkit_config['jailkit_chroot_app_sections'] = $this->jailkit_config['jailkit_chroot_app_sections'] . ' ' . $web['php_jk_section'];
									$jk_temp_config = preg_split('/[\s,]+/', $this->jailkit_config['jailkit_chroot_app_sections']);

									// Merge the arrays and remove duplicates
									$this->jailkit_config[$section] = array_unique($jk_temp_config, SORT_REGULAR);
									sort($this->jailkit_config[$section], SORT_STRING);
								}
							}
						}

						$this->_update_website_security_level();

						$app->system->web_folder_protection($web['document_root'], false);

						$this->_setup_jailkit_chroot();

						$this->_add_jailkit_user();

						//* call the ssh-rsa update function
						$this->_setup_ssh_rsa();

						$this->_setup_shell_php();

						//* Enable the user, an inactive one keeps /bin/false and the lock
						if($data['new']['active'] == 'y') {
							$app->system->usermod($data['new']['username'], 0, 0, '', '/usr/sbin/jk_chrootsh', '', '');
							$app->system->exec_safe('usermod -U ? 2>/dev/null', $data['new']['username']);
						}

						$this->_update_website_security_level();

						$app->system->web_folder_protection($web['document_root'], true);
						$app->log("Jailkit Plugin -> insert username:".$data['new']['username'], LOGLEVEL_DEBUG);
					} else {
						$app->log("Jailkit Plugin -> insert username:".$data['new']['username']. "skipped, Jailkit not selected", LOGLEVEL_DEBUG);
					}

				} else {
					$app->log("Jailkit Plugin -> insert username:".$data['new']['username']." skipped, the user does not exist.", LOGLEVEL_WARN);
				}
			} else {
				$app->log("UID = $uid for shelluser:".$data['new']['username']." not allowed.", LOGLEVEL_ERROR);
			}
		} else {
			$app->log("Skipping insertion of user:".$data['new']['username'].", parent user ".$data['new']['puser']." does not exist.", LOGLEVEL_WARN);
		}
	}

	//* This function is called, when a shell user is updated in the database
	function update($event_name, $data) {
		global $app, $conf;

		$app->uses('system,getconf');

		$security_config = $app->getconf->get_security_config('permissions');
		if($security_config['allow_shell_user'] != 'yes') {
			$app->log('Shell user plugin disabled by security settings.',LOGLEVEL_WARN);
			return false;
		}

		if(!$app->system->is_allowed_user($data['new']['username'], false, false)
			|| !$app->system->is_allowed_user($data['new']['puser'], true, true)
			|| !$app->system->is_allowed_group($data['new']['pgroup'], true, true)) {
			$app->log('Shell user must not be root or in group root.',LOGLEVEL_WARN);
			return false;
		}

		if(is_file($data['new']['dir']) || is_link($data['new']['dir'])) {
			$app->log('Shell user dir must not be existing file or symlink.', LOGLEVEL_WARN);
			return false;
		} elseif(!$app->system->is_allowed_path($data['new']['dir'])) {
			$app->log('Shell user dir is not an allowed path: ' . $data['new']['dir'], LOGLEVEL_WARN);
			return false;
		}

		if($app->system->is_user($data['new']['puser'])) {


			$web = $app->db->queryOneRecord("SELECT web_domain.*, server_php.php_jk_section, server_php.php_cli_binary
          	FROM web_domain
          		LEFT JOIN server_php ON web_domain.server_php_id = server_php.server_php_id
          	WHERE web_domain.domain_id = ?", $data["new"]["parent_domain_id"]);

			$this->web = $web;

			if(!is_array($web)) {
				$app->log('Shell user '.$data['new']['username'].' not processed, the website does not exist.', LOGLEVEL_WARN);
				return false;
			}

			// Get the UID of the parent user
			$uid = intval($app->system->getuid($data['new']['puser']));
			if($uid > $this->min_uid) {

				if($app->system->is_user($data['new']['username'])) {

					/**
					* Setup Jailkit Chroot System If Enabled
					*/
					if($data['new']['chroot'] == "jailkit")
					{

						// load the server configuration options
						$app->uses("getconf");
						$this->data = $data;
						$this->jailkit_config = $app->getconf->get_server_config($conf["server_id"], 'jailkit');

						foreach(array('jailkit_chroot_app_sections', 'jailkit_chroot_app_programs') as $section) {
							// Replace and don't inherit the server's Jailkit config
							if(isset($web[$section]) && $web[$section] != '' ) {
								$this->jailkit_config[$section] = $web[$section];
							}
							if(is_array($this->jailkit_config['jailkit_chroot_app_sections'])) {
								$this->jailkit_config['jailkit_chroot_app_sections'] = implode(' ', $this->jailkit_config['jailkit_chroot_app_sections']);
							}
							// Add selected PHP version to the jailkit chroot
							if($section == 'jailkit_chroot_app_sections') {
								if(isset($web['php_jk_section']) && $web['php_jk_section'] != '' ) {
									if(is_array($this->jailkit_config['jailkit_chroot_app_sections'])) {
										$this->jailkit_config['jailkit_chroot_app_sections'] = implode(' ', $this->jailkit_config['jailkit_chroot_app_sections']);
									}

									$this->jailkit_config['jailkit_chroot_app_sections'] = $this->jailkit_config['jailkit_chroot_app_sections'] . ' ' . $web['php_jk_section'];
									$jk_temp_config = preg_split('/[\s,]+/', $this->jailkit_config['jailkit_chroot_app_sections']);

									// Merge the arrays and remove duplicates
									$this->jailkit_config[$section] = array_unique($jk_temp_config, SORT_REGULAR);
									sort($this->jailkit_config[$section], SORT_STRING);
								}
							}
						}

						$this->_update_website_security_level();

						$app->system->web_folder_protection($web['document_root'], false);

						$this->_setup_jailkit_chroot();

						$this->_add_jailkit_user();

						$this->_setup_shell_php();

						//* call the ssh-rsa update function
						$this->_setup_ssh_rsa();

						$this->_update_website_security_level();

						$app->system->web_folder_protection($web['document_root'], true);
					}

					$app->log("Jailkit Plugin -> update username:".$data['new']['username'], LOGLEVEL_DEBUG);

				} else {
					$app->log("Jailkit Plugin -> update username:".$data['new']['username']." skipped, the user does not exist.", LOGLEVEL_WARN);
				}
			} else {
				$app->log("UID = $uid for shelluser:".$data['new']['username']." not allowed.", LOGLEVEL_ERROR);
			}
		} else {
			$app->log("Skipping update for user:".$data['new']['username'].", parent user ".$data['new']['puser']." does not exist.", LOGLEVEL_WARN);
		}

	}

	//* This function is called, when a shell user is deleted in the database
	/**
	 * TODO: Remove chroot user home and from the chroot passwd file
	 */
	function delete($event_name, $data) {
		global $app, $conf;

		$app->uses('system,getconf');

		$security_config = $app->getconf->get_security_config('permissions');
		if($security_config['allow_shell_user'] != 'yes') {
			$app->log('Shell user plugin disabled by security settings.',LOGLEVEL_WARN);
			return false;
		}

		if(is_file($data['old']['dir']) || is_link($data['old']['dir'])) {
			$app->log('Shell user dir must not be existing file or symlink.', LOGLEVEL_WARN);
			return false;
		} elseif(!$app->system->is_allowed_path($data['old']['dir'])) {
			$app->log('Shell user dir is not an allowed path: ' . $data['old']['dir'], LOGLEVEL_WARN);
			return false;
		}

		if($data['old']['chroot'] == "jailkit")
		{
			$web = $app->db->queryOneRecord("SELECT * FROM web_domain WHERE domain_id = ?", $data['old']['parent_domain_id']);

			$app->uses("getconf");
			$this->jailkit_config = $app->getconf->get_server_config($conf["server_id"], 'jailkit');

			foreach(array('jailkit_chroot_app_sections', 'jailkit_chroot_app_programs', 'jailkit_do_not_remove_paths') as $section) {
				if(isset($web[$section]) && $web[$section] != '' ) {
					$this->jailkit_config[$section] = $web[$section];
				}
			}

			$jailkit_chroot_userhome = $this->_get_home_dir($data['old']['username']);

			$app->system->web_folder_protection($web['document_root'], false);

			$userid = intval($app->system->getuid($data['old']['username']));
			$command = 'killall -u ? ; ';
			$command .= 'userdel -f ? > /dev/null 2>&1';
			$app->system->exec_safe($command, $data['old']['username'], $data['old']['username']);

			// Remove the jailed user from passwd and shadow file inside the jail
			$app->system->removeLine($data['old']['dir'].'/etc/passwd', 'REGEX:/^' . preg_quote($data['old']['username'], '/') . ':/');
			$app->system->removeLine($data['old']['dir'].'/etc/shadow', 'REGEX:/^' . preg_quote($data['old']['username'], '/') . ':/');

			if(@is_dir($data['old']['dir'].$jailkit_chroot_userhome)) {
				$this->_delete_homedir($data['old']['dir'].$jailkit_chroot_userhome,$userid,$data['old']['parent_domain_id']);

				$app->log("Jailkit Plugin -> delete chroot home:".$data['old']['dir'].$jailkit_chroot_userhome, LOGLEVEL_DEBUG);
			}

			if(isset($web['delete_unused_jailkit']) && $web['delete_unused_jailkit'] == 'y') {
				$this->_delete_jailkit_if_unused($web['domain_id']);
			}

			$app->system->web_folder_protection($web['document_root'], true);

		}

		$app->log("Jailkit Plugin -> delete username:".$data['old']['username'], LOGLEVEL_DEBUG);

	}

	function _setup_jailkit_chroot()
	{
		global $app, $conf;

		$options = $app->system->jailkit_link_options($this->jailkit_config);

		$web = $app->db->queryOneRecord("SELECT `domain`, `last_jailkit_hash`, `php_cli_binary` FROM web_domain
			LEFT JOIN server_php ON web_domain.server_php_id = server_php.server_php_id
			WHERE `domain_id` = ?", $this->data["new"]["parent_domain_id"]);


		$sections = isset($this->jailkit_config['jailkit_chroot_app_sections'])
			? (is_array($this->jailkit_config['jailkit_chroot_app_sections'])
				? $this->jailkit_config['jailkit_chroot_app_sections']
				: preg_split('/[\s,]+/', $this->jailkit_config['jailkit_chroot_app_sections']))
			: [];

		$programs = isset($this->jailkit_config['jailkit_chroot_app_programs'])
			? (is_array($this->jailkit_config['jailkit_chroot_app_programs'])
				? $this->jailkit_config['jailkit_chroot_app_programs']
				: preg_split('/[\s,]+/', $this->jailkit_config['jailkit_chroot_app_programs']))
			: [];

		$cron_programs = isset($this->jailkit_config['jailkit_chroot_cron_programs'])
			? (is_array($this->jailkit_config['jailkit_chroot_cron_programs'])
				? $this->jailkit_config['jailkit_chroot_cron_programs']
				: preg_split('/[\s,]+/', $this->jailkit_config['jailkit_chroot_cron_programs']))
			: [];

		$last_updated = array_merge($sections, $programs, $cron_programs);
		$last_updated = array_unique($last_updated, SORT_REGULAR);
		sort($last_updated, SORT_STRING);
		$update_hash = hash('md5', implode(' ', $last_updated));

		// should move return here if $update_hash == $web['last_jailkit_hash'] ?

		// check if the chroot environment is created yet if not create it with a list of program sections from the config
		if(!is_dir($this->data['new']['dir'].'/etc/jailkit'))
		{

			$app->load('tpl');

			$app->system->create_jailkit_chroot($this->data['new']['dir'], $this->jailkit_config['jailkit_chroot_app_sections'], $options);
			$app->log("Added jailkit chroot", LOGLEVEL_DEBUG);

			$this->_add_jailkit_programs($options);

			$tpl = new tpl();
			$tpl->newTemplate("motd.master");

			$tpl->setVar('domain', $web['domain']);

			$motd = $this->data['new']['dir'].'/var/run/motd';
			if(@is_file($motd) || @is_link($motd)) unlink($motd);

			$app->system->file_put_contents($motd, $tpl->grab());

		} else {
			// force update existing jails
			$options[] = 'force';

			$sections = $this->jailkit_config['jailkit_chroot_app_sections'];
			$programs = $this->jailkit_config['jailkit_chroot_app_programs'] . ' '
				  . $this->jailkit_config['jailkit_chroot_cron_programs'];


			if($update_hash == $web['last_jailkit_hash']) {
				return;
			}

			$records = $app->db->queryAllRecords('SELECT web_folder FROM `web_domain` WHERE `parent_domain_id` = ? AND `document_root` = ? AND web_folder != \'\' AND web_folder IS NOT NULL AND `server_id` = ?', $this->data['new']['parent_domain_id'], $this->data['new']['dir'], $conf['server_id']);
			foreach($records as $record) {
				$options[] = 'skip='.$record['web_folder'];
			}

			$options['php_cli_binary'] = $web['php_cli_binary'];

			$app->system->update_jailkit_chroot($this->data['new']['dir'], $sections, $programs, $options);


		}

		// this gets last_jailkit_update out of sync with master db, but that is ok,
		// as it is only used as a timestamp to moderate the frequency of updating on the slaves
		$app->db->query("UPDATE `web_domain` SET `last_jailkit_update` = NOW(), `last_jailkit_hash` = ? WHERE `document_root` = ?", $update_hash, $this->data['new']['dir']);
	}

	function _add_jailkit_programs($opts=array())
	{
		global $app;
		$jailkit_chroot_app_programs = preg_split("/[\s,]+/", $this->jailkit_config['jailkit_chroot_app_programs']);
		if(is_array($jailkit_chroot_app_programs) && !empty($jailkit_chroot_app_programs)){
			foreach($jailkit_chroot_app_programs as $jailkit_chroot_app_program){
				$jailkit_chroot_app_program = trim($jailkit_chroot_app_program);
				if(is_file($jailkit_chroot_app_program) || is_dir($jailkit_chroot_app_program)){
					//copy over further programs and its libraries
					$app->system->create_jailkit_programs($this->data['new']['dir'], $jailkit_chroot_app_program, $opts);
					$app->log("Added programs to jailkit chroot", LOGLEVEL_DEBUG);
				}
			}
		}
	}

	function _get_home_dir($username)
	{
		return str_replace("[username]", $username, $this->jailkit_config['jailkit_chroot_home']);
	}

	function _add_jailkit_user()
	{
		global $app;

		// add the user to the chroot
		$jailkit_chroot_userhome = $this->_get_home_dir($this->data['new']['username']);
		if(isset($this->data['old']['username'])) {
			$jailkit_chroot_userhome_old = $this->_get_home_dir($this->data['old']['username']);
		} else {
			$jailkit_chroot_userhome_old = '';
		}
		$jailkit_chroot_puserhome = $this->_get_home_dir($this->data['new']['puser']);

		if(!is_dir($this->data['new']['dir'].'/etc')) $app->system->mkdir($this->data['new']['dir'].'/etc', false, 0755, true);
		if(!is_file($this->data['new']['dir'].'/etc/passwd')) touch($this->data['new']['dir'].'/etc/passwd');

		// IMPORTANT!
		// ALWAYS create the user. Even if the user was created before
		// if we check if the user exists, then a update (no shell -> jailkit) will not work
		// and the user has FULL ACCESS to the root of the server!
		$app->system->create_jailkit_user($this->data['new']['username'], $this->data['new']['dir'], $jailkit_chroot_userhome, $this->data['new']['shell'], $this->data['new']['puser'], $jailkit_chroot_puserhome);

		$shell = '/usr/sbin/jk_chrootsh';
		if($this->data['new']['active'] != 'y') $shell = '/bin/false';

		$app->system->usermod($this->data['new']['username'], 0, 0, $this->data['new']['dir'].'/.'.$jailkit_chroot_userhome, $shell);
		$app->system->usermod($this->data['new']['puser'], 0, 0, $this->data['new']['dir'].'/.'.$jailkit_chroot_puserhome, '/usr/sbin/jk_chrootsh');

		if(!is_dir($this->data['new']['dir'].$jailkit_chroot_userhome)) {
			if(is_dir($this->data['old']['dir'].$jailkit_chroot_userhome_old)) {
				$app->system->rename($this->data['old']['dir'].$jailkit_chroot_userhome_old,$this->data['new']['dir'].$jailkit_chroot_userhome);
			} else {
				$app->system->mkdir($this->data['new']['dir'].$jailkit_chroot_userhome, false, 0750, true);
			}
		}
		$app->system->chown($this->data['new']['dir'].$jailkit_chroot_userhome, $this->data['new']['username']);
		$app->system->chgrp($this->data['new']['dir'].$jailkit_chroot_userhome, $this->data['new']['pgroup']);

		$app->log("Added created jailkit user home in: ".$this->data['new']['dir'].$jailkit_chroot_userhome, LOGLEVEL_DEBUG);

		if(!is_dir($this->data['new']['dir'].$jailkit_chroot_puserhome)) mkdir($this->data['new']['dir'].$jailkit_chroot_puserhome, 0750, true);
		$app->system->chown($this->data['new']['dir'].$jailkit_chroot_puserhome, $this->data['new']['puser']);
		$app->system->chgrp($this->data['new']['dir'].$jailkit_chroot_puserhome, $this->data['new']['pgroup']);

		// Create user .my.cnf file
		// Necessary for MySQL client to connect to the DB server for Jailkit users
		// TODO: If the web has only one DB assigned, which is also located on a remote DB server instead of localhost, then add client connection params here
		$mycnf = $this->data['new']['dir'].$jailkit_chroot_userhome .  '/.my.cnf';
		if(!file_exists($this->data['new']['dir'].$jailkit_chroot_userhome . '/.my.cnf')) {
			$app->load('tpl');

			$tpl = new tpl();
			$tpl->newTemplate("user_my.cnf.master");

			//* written as the website user
			$app->system->file_put_contents($mycnf, $tpl->grab(), false, $this->data['new']['puser']);
			$app->system->chmod($mycnf, 0600, false, $this->data['new']['puser']);
			$app->log("Added user .my.cnf: ".$this->data['new']['dir'].$jailkit_chroot_userhome . '/.my.cnf', LOGLEVEL_DEBUG);
		}

		$app->log("Added jailkit parent user home in: ".$this->data['new']['dir'].$jailkit_chroot_puserhome, LOGLEVEL_DEBUG);


	}

	//* Update the website root directory permissions depending on the security level
	function _update_website_security_level() {
		global $app, $conf;

		// load the server configuration options
		$app->uses("getconf");
		$web_config = $app->getconf->get_server_config($conf["server_id"], 'web');

		// Get the parent website of this shell user
		$web = $app->db->queryOneRecord("SELECT * FROM web_domain WHERE domain_id = ?", $this->data['new']['parent_domain_id']);

		//* If the security level is set to high
		if($web_config['security_level'] == 20 && is_array($web)) {
			$app->system->web_folder_protection($web["document_root"], false);
			$app->system->chmod($web["document_root"], 0755);
			$app->system->chown($web["document_root"], 'root');
			$app->system->chgrp($web["document_root"], 'root');
			$app->system->web_folder_protection($web["document_root"], true);
		}

	}

	private function _setup_ssh_rsa() {
		global $app;
		$app->log("ssh-rsa setup shelluser_jailkit", LOGLEVEL_DEBUG);
		// Get the client ID, username, and the key
		$domain_data = $app->db->queryOneRecord('SELECT sys_groupid FROM web_domain WHERE web_domain.domain_id = ?', $this->data['new']['parent_domain_id']);
		$sys_group_data = $app->db->queryOneRecord('SELECT * FROM sys_group WHERE sys_group.groupid = ?', $domain_data['sys_groupid']);
		$id = (is_array($sys_group_data) && isset($sys_group_data['client_id']))?intval($sys_group_data['client_id']):0;
		$username= (is_array($sys_group_data) && isset($sys_group_data['name']))?$sys_group_data['name']:'';
		$client_data = $app->db->queryOneRecord('SELECT * FROM client WHERE client.client_id = ?', $id);
		$userkey = (is_array($client_data) && isset($client_data['ssh_rsa']))?$client_data['ssh_rsa']:'';
		unset($domain_data);
		unset($client_data);

		// ssh-rsa authentication variables
		$sshrsa = (string)($this->data['new']['ssh_rsa'] ?? '');
		$usrdir = $this->data['new']['dir'].'/'.$this->_get_home_dir($this->data['new']['username']);
		$sshdir = $usrdir.'/.ssh';
		$sshkeys= $usrdir.'/.ssh/authorized_keys';
		if(!$app->system->checkpath($sshkeys)) {
			$app->log('Action aborted, symlink or invalid characters in the path: '.$sshkeys, LOGLEVEL_WARN);
			return;
		}

		$app->uses('file');
		$sshrsa = $app->file->unix_nl($sshrsa);
		$sshrsa = $app->file->remove_blank_lines($sshrsa, 0);

		// If this user has no key yet, generate a pair
		if($userkey == '' && $id > 0){
			//Generate ssh-rsa-keys
			$app->uses('functions');
			$app->functions->generate_ssh_key($id, $username);
			$app->log("ssh-rsa keypair generated for ".$username, LOGLEVEL_DEBUG);
		};

		//* the key file is read and written as the website user
		$ssh_user = $this->data['new']['puser'];

		if(!file_exists($sshkeys)){
			// add the keys of the authorized_keys template (server setting, empty: none)
			if(!is_dir($sshdir)) $app->system->mkdir($sshdir, false, 0700, true, $ssh_user);
			$app->system->chmod($sshdir, 0700, false, $ssh_user);
			$authorized_keys_template = $this->jailkit_config['jailkit_chroot_authorized_keys_template'];
			$existing_keys = false;
			if(is_file($authorized_keys_template)) {
				// only the public key lines of the template (with or without options)
				$existing_keys = array_values(preg_grep('/^(?!\s*#).*(?:^|\s)(?:ssh-[a-z0-9-]+|ecdsa-sha2-nistp\d+|sk-[a-z0-9@.-]+|[a-z0-9.-]+-cert-v01@openssh\.com)\s+AAAA[0-9A-Za-z+\/]+={0,3}(?:\s|$)/', explode("\n", (string)$app->system->file_get_contents($authorized_keys_template))));
			}

			// Remove duplicate keys
			$new_keys = (!is_null($userkey))?explode("\n", $userkey):array();
			if(is_array($existing_keys)) {
				$final_keys_arr = @array_merge($existing_keys, $new_keys);
			} else {
				$final_keys_arr = $new_keys;
			}
			$new_final_keys_arr = array();
			if(is_array($final_keys_arr) && !empty($final_keys_arr)){
				foreach($final_keys_arr as $key => $val){
					$new_final_keys_arr[$key] = trim($val);
				}
			}
			$final_keys = implode("\n", array_flip(array_flip($new_final_keys_arr))) . "\n";

			// add the user's key
			$final_keys = $app->file->remove_blank_lines($final_keys, 0);
			$app->system->file_put_contents($sshkeys, ($final_keys == '' ? '' : $final_keys."\n"), false, $ssh_user);
			$app->log("ssh-rsa authorisation keyfile created in ".$sshkeys, LOGLEVEL_DEBUG);
		}

		//* Get the keys
		$existing_keys = $app->system->file_get_contents($sshkeys, false, $ssh_user);
		if($existing_keys === false && file_exists($sshkeys)) {
			$app->log('Could not read file '.$sshkeys, LOGLEVEL_WARN);
			return;
		}
		$existing_keys = explode("\n", (string)$existing_keys);
		$new_keys = explode("\n", $sshrsa);
		$old_keys = explode("\n", (string)($this->data['old']['ssh_rsa'] ?? ''));

		//* Remove all old keys
		if(is_array($old_keys)) {
			foreach($old_keys as $key => $val) {
				$k = array_search(trim($val), $existing_keys);
				if($k !== false) {
					unset($existing_keys[$k]);
				}
			}
		}

		//* merge the remaining keys and the ones fom the ispconfig database.
		if(is_array($new_keys)) {
			$final_keys_arr = array_merge($existing_keys, $new_keys);
		} else {
			$final_keys_arr = $existing_keys;
		}

		$new_final_keys_arr = array();
		if(is_array($final_keys_arr) && !empty($final_keys_arr)){
			foreach($final_keys_arr as $key => $val){
				$new_final_keys_arr[$key] = trim($val);
			}
		}
		$final_keys = implode("\n", array_flip(array_flip($new_final_keys_arr)));

		// add the custom key
		$final_keys = $app->file->remove_blank_lines($final_keys, 0);
		$app->system->file_put_contents($sshkeys, ($final_keys == '' ? '' : $final_keys."\n"), false, $ssh_user);
		$app->log("ssh-rsa key updated in ".$sshkeys, LOGLEVEL_DEBUG);

		// set proper file permissions
		$app->system->exec_safe("chown -R ?:? ?", $this->data['new']['puser'], $this->data['new']['pgroup'], $sshdir);
		$app->system->chmod($sshkeys, 0600, false, $ssh_user);

	}

	private function _delete_homedir($homedir,$userid,$parent_domain_id) {
		global $app, $conf;

		// check if we have to delete the dir
				$check = $app->db->queryOneRecord('SELECT shell_user_id FROM `shell_user` WHERE `dir` = ?', $homedir);

				if(!$check && is_dir($homedir)) {
					$web = $app->db->queryOneRecord("SELECT * FROM web_domain WHERE domain_id = ?", $parent_domain_id);
					$app->system->web_folder_protection($web['document_root'], false);

					// delete dir
					if(substr($homedir, -1) !== '/') $homedir .= '/';
					$files = array('.bash_logout', '.bash_history', '.bashrc', '.profile');
					$dirs = array('.ssh', '.cache');
					foreach($files as $delfile) {
						if(is_file($homedir . $delfile) && fileowner($homedir . $delfile) == $userid) unlink($homedir . $delfile);
					}
					foreach($dirs as $deldir) {
						if(is_dir($homedir . $deldir) && fileowner($homedir . $deldir) == $userid) $app->system->exec_safe('rm -rf ?', $homedir . $deldir);
					}
					$empty = true;
					$dirres = opendir($homedir);
					if($dirres) {
						while(($entry = readdir($dirres)) !== false) {
							if($entry != '.' && $entry != '..') {
								$empty = false;
								break;
							}
						}
						closedir($dirres);
					}
					if($empty == true) {
						rmdir($homedir);
					}
					unset($files);
					unset($dirs);

					$app->system->web_folder_protection($web['document_root'], true);
				}

	}

	private function _delete_jailkit_if_unused($parent_domain_id) {
		global $app, $conf;

		// get jail directory
		$parent_domain = $app->db->queryOneRecord("SELECT * FROM `web_domain` WHERE `domain_id` = ? OR `parent_domain_id` = ? AND `document_root` IS NOT NULL", $parent_domain_id, $parent_domain_id);
		if(!is_dir($parent_domain['document_root'])) {
			return;
		}

		// chroot is used by php-fpm
		if(isset($parent_domain['php_fpm_chroot']) && $parent_domain['php_fpm_chroot'] == 'y') {
			return;
		}

		// check for any shell_user using this jail
		$inuse = $app->db->queryOneRecord('SELECT shell_user_id FROM `shell_user` WHERE `parent_domain_id` = ? AND `chroot` = ?', $parent_domain_id, 'jailkit');
		if($inuse) {
			return;
		}

		// check for any cron job using this jail
		$inuse = $app->db->queryOneRecord('SELECT id FROM `cron` WHERE `parent_domain_id` = ? AND `type` = ?', $parent_domain_id, 'chrooted');
		if($inuse) {
			return;
		}

		$options = array();
		$records = $app->db->queryAllRecords('SELECT web_folder FROM `web_domain` WHERE `parent_domain_id` = ? AND `document_root` = ? AND web_folder != \'\' AND web_folder IS NOT NULL AND `server_id` = ?', $parent_domain_id, $parent_domain['document_root'], $conf['server_id']);
		foreach($records as $record) {
			$options[] = 'skip='.$record['web_folder'];
		}

		$app->system->delete_jailkit_chroot($parent_domain['document_root'], $options);

		// this gets last_jailkit_update out of sync with master db, but that is ok,
		// as it is only used as a timestamp to moderate the frequency of updating on the slaves
		$app->db->query("UPDATE `web_domain` SET `last_jailkit_update` = NOW(), `last_jailkit_hash` = NULL WHERE `document_root` = ?", $parent_domain['document_root']);
	}



	function _setup_shell_php() {
		global $app;


		// Create .bashrc file
		$app->load('tpl');
		$tpl = new tpl();

		$os_type = $app->system->get_os_type();
		$used_os_type = isset($os_type['type']) ? $os_type['type'] : 'unknown';

		$web_docroot = rtrim($this->web['document_root'], '/');

		if($used_os_type == "debian" || $used_os_type == "ubuntu") {
			$tpl->newTemplate("bashrc_user_deb.master");
			$php_alternatives = $web_docroot . '/etc/alternatives/php';
			$home_php = $php_alternatives;
		} elseif($used_os_type == "redhat") {
			$tpl->newTemplate("bashrc_user_redhat.master");
			$home_php = $web_docroot . '/home/' . $this->data['new']['username'] . '/.local/bin/php';
		} else {
			$tpl->newTemplate("bashrc_user_generic.master");
			$home_php = $web_docroot . '/home/' . $this->data['new']['username'] . '/.local/bin/php';
		}

		// Predefine some template vars
		$tpl->setVar('jailkit_chroot', 'y');
		$tpl->setVar('domain', $this->web['domain']);
		$tpl->setVar('home_dir', $this->_get_home_dir(""));

		//$php_bin_dir = dirname($this->web['php_cli_binary']);
		//* the default PHP: /usr/bin/php links to /etc/alternatives/php on Debian, the jail gets a link to the binary behind it
		$php_cli_binary = isset($this->web['php_cli_binary']) && $this->web['php_cli_binary'] ? $this->web['php_cli_binary'] : (realpath('/usr/bin/php') ?: '/usr/bin/php');
		$php_bin_dir = dirname($php_cli_binary);
		$php_binary_path = $web_docroot . $php_cli_binary;
		//* the php link below the home directory is set as the website user, the one in /etc/alternatives of the jail as root
		$php_link_user = ($used_os_type == "debian" || $used_os_type == "ubuntu") ? 'root' : $this->data['new']['puser'];


		$bashrc = $this->web['document_root'] . '/home/' . $this->data['new']['username'] . '/.bashrc';

		//* written as the website user, an existing file is replaced
		$app->system->file_put_contents($bashrc, $tpl->grab(), false, $this->data['new']['puser']);

		$app->log("Added bashrc script: " . $bashrc, LOGLEVEL_DEBUG);

		unset($tpl);

		if(($this->web['server_php_id'] > 0) && empty($this->web['php_cli_binary'])) {
			$app->log("The PHP cli binary is not set for the selected PHP version. Affected web: " . $this->web['domain'], LOGLEVEL_WARN);
			return;
		}

		// Delete the PHP symlink in ~/.local/bin. This is necessary if we switch a shelluser's shell from none to jaikit!
		// The symlink will be recreated later in this function, regardless of the chosen shell.
		// In case you want to keep the symlink in .home/php, you can create a lock file ".lock_homephp" in the same directory.
		// This can be useful if you want to keep the PHP binary in the jailkit chroot for some reason, instead of /etc/alternatives/php if you use a OS that uses alternatives.
		if($used_os_type == "debian" || $used_os_type == "ubuntu") {
			if(file_exists($web_docroot . '/home/' . $this->data['new']['username'] . '/.local/bin/php') && !file_exists($web_docroot . '/home/' . $this->data['new']['username'] . '/.local/bin/.lock_homephp')) {
				$app->system->exec_safe('sudo -u ? rm -f -- ?', $this->data['new']['puser'], $web_docroot . '/home/' . $this->data['new']['username'] . '/.local/bin/php');
			} else {
				$app->log("Lock file .lock_homephp for PHP exists in " . $web_docroot . '/home/' . $this->data['new']['username'] . '/.local/bin/.lock_homephp', LOGLEVEL_DEBUG);
			}
		}


		// Check if the web's used PHP binary exists in jail
		if(!file_exists($php_binary_path)) {

			// The configured PHP binary is not present at the expected path in the jail.
			// Check if any other PHP binary is available in the jail (e.g. provided through a
			// global jailkit section) and use the most recent version as fallback. Only warn
			// if there is no usable PHP binary in the jail at all.
			$fallback_php = $app->system->get_newest_php_bin($web_docroot . $php_bin_dir);
			$fallback_php_bin = !empty($fallback_php) ? str_replace($web_docroot, '', $fallback_php) : '';

			if(!empty($fallback_php_bin) && file_exists($fallback_php_bin)) {
				$app->system->exec_safe('sudo -u ? ln -sfn -- ? ?', $php_link_user, $fallback_php_bin, $home_php);
				$app->log("The configured PHP cli binary " . $php_cli_binary . " is not available in the jail of the web " . $this->web['domain'] . ". Using " . $fallback_php_bin . " from the jail as a fallback PHP binary instead.", LOGLEVEL_DEBUG);
			} else {
				$app->log("The PHP cli binary " . $php_cli_binary . " is not available in the jail of the web " . $this->web['domain'] . " / SSH/SFTP user: " . $this->data['new']['username'] . ". Check your Jailkit setup!", empty($this->web['php_cli_binary']) ? LOGLEVEL_DEBUG : LOGLEVEL_WARN);
			}

		} else {
			// Create symlink to PHP binary in jail
			$app->system->exec_safe('sudo -u ? ln -sfn -- ? ?', $php_link_user, $php_cli_binary, $home_php);
			$app->log("Created symlink from " . $home_php . " to PHP binary: " . $php_cli_binary, LOGLEVEL_DEBUG);
		}
	}
} // end class

?>
