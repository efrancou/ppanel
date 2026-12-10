<?php

/*
Copyright (c) 2007 - 2009, Till Brehm, projektfarm Gmbh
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

class getmail_plugin {

	var $plugin_name = 'getmail_plugin';
	var $class_name = 'getmail_plugin';

	var $getmail_config_dir = '';

	//* This function is called during ispconfig installation to determine
	//  if a symlink shall be created for this plugin.
	function onInstall() {
		global $conf;

		if($conf['services']['mail'] == true) {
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

		$app->plugins->registerEvent('mail_get_insert', 'getmail_plugin', 'insert');
		$app->plugins->registerEvent('mail_get_update', 'getmail_plugin', 'update');
		$app->plugins->registerEvent('mail_get_delete', 'getmail_plugin', 'delete');



	}

	function insert($event_name, $data) {
		global $app, $conf;

		$this->update($event_name, $data);

	}

	function update($event_name, $data) {
		global $app, $conf;

		// Do not write getmail config files on mirror servers to avoid double fetching of emails.
		if($conf['mirror_server_id'] > 0) return true;

		// load the server specific configuration options for getmail
		$app->uses("getconf");
		$getmail_config = $app->getconf->get_server_config($conf["server_id"], 'getmail');
		$this->getmail_config_dir = $getmail_config["getmail_config_dir"];

		// The config file is still written, it is used once getmail is installed
		if(!$app->system->is_installed('getmail')) {
			$app->log('getmail is not installed, the Fetchmail account '.intval($data['new']['mailget_id']).' is not fetched.', LOGLEVEL_WARN);
		}

		// Check if the config directory exists.
		if(!is_dir($this->getmail_config_dir)) {
			$app->log("Getmail config directory '".$this->getmail_config_dir."' does not exist.", LOGLEVEL_ERROR);
		} else {

			// Delete the config file first, if it exists
			$this->delete($event_name, $data);

			// Get the new config file path
			$config_file_path = $this->getmail_config_dir.'/mail_get_'.intval($data["new"]["mailget_id"]).'.conf';
			if(stristr($config_file_path, "..") or stristr($config_file_path, "|") or stristr($config_file_path, ";") or stristr($config_file_path, '$')) {
				$app->log("Possibly faked path for getmail config file: '$config_file_path'. File is not written.", LOGLEVEL_ERROR);
				return false;
			}

			// Verify the resolved path is within the getmail config directory
			$real_config_dir = realpath($this->getmail_config_dir);
			$real_config_file = realpath($config_file_path);
			if($real_config_file !== false && strpos($real_config_file, $real_config_dir) !== 0) {
				$app->log("Resolved getmail config path '$real_config_file' is outside config directory '$real_config_dir'. File is not written.", LOGLEVEL_ERROR);
				return false;
			}

			if($data["new"]["active"] == 'y') {
				// Open master template
				if(file_exists($conf["rootpath"].'/conf-custom/getmail.conf.master')) {
					$tpl = file_get_contents($conf["rootpath"].'/conf-custom/getmail.conf.master');
				} else {
					$tpl = file_get_contents($conf["rootpath"].'/conf/getmail.conf.master');
				}

				// Shall emails be deleted after retrieval
				if($data["new"]["source_delete"] == 'y') {
					$tpl = str_replace('{DELETE}', 'true', $tpl);
				} else {
					$tpl = str_replace('{DELETE}', 'false', $tpl);
				}

				if($data["new"]["source_read_all"] == 'y') {
					$tpl = str_replace('{READ_ALL}', 'true', $tpl);
				} else {
					$tpl = str_replace('{READ_ALL}', 'false', $tpl);
				}

				// Set the data retriever
				if($data["new"]["type"] == 'pop3') {
					$tpl = str_replace('{TYPE}', 'SimplePOP3Retriever', $tpl);
				} elseif ($data["new"]["type"] == 'imap') {
					$tpl = str_replace('{TYPE}', 'SimpleIMAPRetriever', $tpl);
				} elseif ($data["new"]["type"] == 'pop3ssl') {
					$tpl = str_replace('{TYPE}', 'SimplePOP3SSLRetriever', $tpl);
				} elseif ($data["new"]["type"] == 'imapssl') {
					$tpl = str_replace('{TYPE}', 'SimpleIMAPSSLRetriever', $tpl);
				}

				// Strip newlines and null bytes from all values to prevent INI section injection
				$server = str_replace(array("\r", "\n", "\0"), '', $data["new"]["source_server"]);
				$username = str_replace(array("\r", "\n", "\0"), '', $data["new"]["source_username"]);
				$password = str_replace(array("\r", "\n", "\0"), '', $data["new"]["source_password"]);
				$destination = str_replace(array("\r", "\n", "\0"), '', $data["new"]["destination"]);

				// Validate destination is a valid email address
				if(!preg_match('/^[a-zA-Z0-9._%+\-]+@[a-zA-Z0-9.\-]+\.[a-zA-Z0-9\-]{2,63}$/', $destination)) {
					$app->log("Invalid destination email address in getmail config: '$destination'. File is not written.", LOGLEVEL_ERROR);
					return false;
				}

				$tpl = str_replace('{SERVER}', $server, $tpl);
				$tpl = str_replace('{USERNAME}', $username, $tpl);
				$tpl = str_replace('{PASSWORD}', $password, $tpl);
				$tpl = str_replace('{DESTINATION}', $destination, $tpl);

				// Verify the config file path is not a symlink before writing
				if(is_link($config_file_path)) {
					$app->log("Symlink detected at getmail config path: '$config_file_path'. File is not written.", LOGLEVEL_ERROR);
					@unlink($config_file_path);
					return false;
				}

				// Write the config file as the getmail user, who owns the directory.
				if($app->system->file_put_contents($config_file_path, $tpl, false, 'getmail') === false) {
					$app->log("Could not write Getmail config file: $config_file_path", LOGLEVEL_WARN);
					return false;
				}
				$app->log("Writing Getmail config file: $config_file_path", LOGLEVEL_DEBUG);
				$app->system->chmod($config_file_path, 0400, false, 'getmail');
				unset($tpl);
				unset($config_file_path);

			} else {
				// If record is set to inactive, we will delete the file
				if(is_link($config_file_path)) {
					$app->log("Symlink detected at getmail config path: '$config_file_path'. File is not deleted.", LOGLEVEL_ERROR);
					@unlink($config_file_path);
					return false;
				}
				if(is_file($config_file_path)) unlink($config_file_path);
			}
		}
	}

	function delete($event_name, $data) {
		global $app, $conf;

		// load the server specific configuration options for getmail
		$app->uses("getconf");
		$getmail_config = $app->getconf->get_server_config($conf["server_id"], 'getmail');
		$this->getmail_config_dir = $getmail_config["getmail_config_dir"];

		if(empty($data["old"]["mailget_id"])) return;

		// Files of older versions are named after the source server and user name, remove such a file only when it holds the account of this record
		$legacy_file = $this->getmail_config_dir.'/'.$this->_clean_path($data["old"]["source_server"]).'_'.$this->_clean_path($data["old"]["source_username"]).'.conf';
		if(is_file($legacy_file) && !is_link($legacy_file) && $this->_is_config_of($legacy_file, $data["old"])) unlink($legacy_file);

		$config_file_path = $this->getmail_config_dir.'/mail_get_'.intval($data["old"]["mailget_id"]).'.conf';
		if(stristr($config_file_path, "..") || stristr($config_file_path, "|") || stristr($config_file_path, ";") || stristr($config_file_path, '$')) {
			$app->log("Possibly faked path for getmail config file: '$config_file_path'. File is not written.", LOGLEVEL_ERROR);
			return false;
		}

		// Verify the resolved path is within the getmail config directory
		$real_config_dir = realpath($this->getmail_config_dir);
		$real_config_file = realpath($config_file_path);
		if($real_config_file !== false && strpos($real_config_file, $real_config_dir) !== 0) {
			$app->log("Resolved getmail config path '$real_config_file' is outside config directory '$real_config_dir'. File is not deleted.", LOGLEVEL_ERROR);
			return false;
		}

		if(is_link($config_file_path)) {
			$app->log("Symlink detected at getmail config path: '$config_file_path'. File is not deleted.", LOGLEVEL_ERROR);
			@unlink($config_file_path);
			return false;
		}
		if(is_file($config_file_path)) unlink($config_file_path);
	}

	function _is_config_of($file, $rec) {
		$lines = file($file, FILE_IGNORE_NEW_LINES);
		if(!is_array($lines)) return false;
		// compare without the spaces around '=', a custom template may write them differently
		$normalize = function($line) {
			return preg_replace('/^\s*(\w+)\s*=\s*/', '$1=', rtrim($line, "\r"));
		};
		$lines = array_map($normalize, $lines);
		foreach(array('server' => 'source_server', 'username' => 'source_username', 'password' => 'source_password') as $key => $field) {
			if(!in_array($normalize($key.' = '.str_replace(array("\r", "\n", "\0"), '', $rec[$field])), $lines, true)) return false;
		}
		return true;
	}

	function _clean_path($input) {
		return preg_replace('/[^A-Za-z0-9\-_]/', '_', $input);
	}


} // end class

?>
