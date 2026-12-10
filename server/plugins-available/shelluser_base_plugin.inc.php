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

class shelluser_base_plugin {

	//* $plugin_name and $class_name have to be the same then the name of this class
	var $plugin_name = 'shelluser_base_plugin';
	var $class_name = 'shelluser_base_plugin';
	var $min_uid = 499;
	var $data = array();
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

		//* Check if the resulting path is inside the docroot
		$web = $app->db->queryOneRecord("SELECT * FROM web_domain
			LEFT JOIN server_php ON web_domain.server_php_id = server_php.server_php_id
			WHERE `domain_id` = ?", $data["new"]["parent_domain_id"]);

		$this->web = $web;

		if(!is_array($web)) {
			$app->log('Shell user '.$data['new']['username'].' not processed, the website does not exist.', LOGLEVEL_WARN);
			return false;
		}

		if(substr($data['new']['dir'],0,strlen($web['document_root'])) != $web['document_root']) {
			$app->log('Directory of the shell user is outside of website docroot.',LOGLEVEL_WARN);
			return false;
		}
		if(strpos($data['new']['dir'], '/../') !== false || substr($data['new']['dir'],-3) == '/..') {
			$app->log('Directory of the shell user is not valid.',LOGLEVEL_WARN);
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

		if($data['new']['active'] != 'y' || $data['new']['chroot'] == "jailkit") $data['new']['shell'] = '/bin/false';

		if($app->system->is_user($data['new']['puser'])) {

			// Get the UID of the parent user
			$uid = intval($app->system->getuid($data['new']['puser']));
			if($uid > $this->min_uid) {
				//* Remove webfolder protection
				$app->system->web_folder_protection($web['document_root'], false);

				//* Home directory of the new shell user
				$homedir = $data['new']['dir'].'/home/'.$data['new']['username'];

				// Create home base directory if it does not exist
				if(!is_dir($data['new']['dir'].'/home')){
					$app->file->mkdirs($data['new']['dir'].'/home', '0755');
				}

				// Change ownership of home base dir to root user
				$app->system->chown($data['new']['dir'].'/home','root');
				$app->system->chgrp($data['new']['dir'].'/home','root');
				$app->system->chmod($data['new']['dir'].'/home',0755);

				if(!is_dir($homedir)){
					$app->file->mkdirs($homedir, '0750');
					$app->system->chown($homedir,$data['new']['puser'],false);
					$app->system->chgrp($homedir,$data['new']['pgroup'],false);
				}

				$command = 'useradd -M -d ? -g ? -o'; // non unique
				$command .= ' -s ? -u ? ?';
				$app->system->exec_safe($command, $homedir, $data['new']['pgroup'], $data['new']['shell'], $uid, $data['new']['username']);

				$app->log("Executed command: ".$command, LOGLEVEL_DEBUG);
				$app->log("Added shelluser: ".$data['new']['username'], LOGLEVEL_DEBUG);

				if($data['new']['password'] != '') {
					$retval = null;
					$stderr = '';
					$app->system->pipe_exec('chpasswd -e ' . escapeshellarg($data['new']['username']), $data['new']['username'] . ':' . $data['new']['password'], $retval, $stderr);
					if($retval != 0) {
						$app->log("Command chpasswd failed for user ".$data['new']['username'] . ' with code ' . $retval . ': ' . $stderr, LOGLEVEL_WARN);
					}
				}

				$this->_set_account_expiry($data['new']);

				$app->system->chown($data['new']['dir'], 'root', false);
				$app->system->chgrp($data['new']['dir'], 'root', false);

				// call the ssh-rsa update function, the jailkit plugin writes the keys of a jailkit user into the jail
				$app->uses("getconf");
				$this->data = $data;
				if($data['new']['chroot'] != 'jailkit') $this->_setup_ssh_rsa();

				//* the files in the home directory are written as the website user
				$home_user = $data['new']['puser'];

				//* Create .bash_history file
				$app->system->touch($homedir.'/.bash_history', false, $home_user);
				$app->system->chmod($homedir.'/.bash_history', 0600, false, $home_user);

				//* Create .profile file
				$app->system->touch($homedir.'/.profile', false, $home_user);
				$app->system->chmod($homedir.'/.profile', 0644, false, $home_user);

				$profile_content = "if [ -f ~/.bashrc ]
then
	. ~/.bashrc
fi

";
				$app->system->file_put_contents($homedir.'/.profile', $profile_content, false, $home_user);

				//* Create the .bashrc.d directory for ease of use and a more customisable bashrc environment
				if(!is_dir($homedir.'/.bashrc.d')){
					$app->system->mkdir($homedir.'/.bashrc.d', false, 0750, false, $home_user);
					$app->system->chmod($homedir.'/.bashrc.d', 0750, false, $home_user);
				}

				//* Specified in FHS 3.0, https://refspecs.linuxfoundation.org/FHS_3.0/index.html
				//* Supported by Systemd/XDG, provides binaries via user ~/.local/bin directory and PATH
				if(!is_dir($homedir.'/.local/bin')){
					$app->system->mkdir($homedir.'/.local/bin', false, 0750, true, $home_user);
					$app->system->chmod($homedir.'/.local', 0750, false, $home_user);
					$app->system->chmod($homedir.'/.local/bin', 0750, false, $home_user);
				}

				if($data['new']['chroot'] != 'jailkit') {
					$this->_setup_shell_php();
				}

				// Create symlinks for conveniance, SFTP user should not land in an empty dir.
				if(!is_link($homedir.'/web')) symlink('../../web', $homedir.'/web');
				if(!is_link($homedir.'/log')) symlink('../../log', $homedir.'/log');
				if(!is_link($homedir.'/private')) symlink('../../private', $homedir.'/private');

				//* Disable shell user temporarily if we use jailkit
				if($data['new']['chroot'] == 'jailkit') {
					$command = 'usermod -s /bin/false -L ? 2>/dev/null';
					$app->system->exec_safe($command, $data['new']['username']);
					$app->log("Disabling shelluser temporarily: ".$command, LOGLEVEL_DEBUG);
				}

				//* Add webfolder protection again
				$app->system->web_folder_protection($web['document_root'], true);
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

		//* Check if the resulting path is inside the docroot
		$web = $app->db->queryOneRecord("SELECT * FROM web_domain
			LEFT JOIN server_php ON web_domain.server_php_id = server_php.server_php_id
			WHERE `domain_id` = ?", $data["new"]["parent_domain_id"]);

		$this->web = $web;

		if(!is_array($web)) {
			$app->log('Shell user '.$data['new']['username'].' not processed, the website does not exist.', LOGLEVEL_WARN);
			return false;
		}

		if(substr($data['new']['dir'],0,strlen($web['document_root'])) != $web['document_root']) {
			$app->log('Directory of the shell user is outside of website docroot.',LOGLEVEL_WARN);
			return false;
		}

		if(strpos($data['new']['dir'], '/../') !== false || substr($data['new']['dir'],-3) == '/..') {
			$app->log('Directory of the shell user is not valid.',LOGLEVEL_WARN);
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

		//* a jailkit user gets its shell and home in the jail from the jailkit plugin
		if($data['new']['active'] != 'y' || $data['new']['chroot'] == "jailkit") $data['new']['shell'] = '/bin/false';

		if($app->system->is_user($data['new']['puser'])) {
			// Get the UID of the parent user
			$uid = intval($app->system->getuid($data['new']['puser']));
			if($uid > $this->min_uid) {

				//* Home directory of the shell user
				if($data['new']['chroot'] == 'jailkit') {
					$homedir = $data['new']['dir'];
					$homedir_old = $data['old']['dir'];
				} else {
					$homedir = $data['new']['dir'].'/home/'.$data['new']['username'];
					$homedir_old = $data['old']['dir'].'/home/'.$data['old']['username'];
				}

				$app->log("Homedir New: ".$homedir, LOGLEVEL_DEBUG);
				$app->log("Homedir Old: ".$homedir_old, LOGLEVEL_DEBUG);

				// Check if the user that we want to update exists, if not, we insert it
				if($app->system->is_user($data['old']['username'])) {
					//* Remove webfolder protection
					$app->system->web_folder_protection($web['document_root'], false);

					//* the home directory is already at the new path when the website was moved with it
					if($homedir != $homedir_old && is_dir($homedir_old)){
						// Rename dir, in case the new directory exists already.
						if(is_dir($homedir)) {
							$app->log("New Homedir exists, renaming it to ".$homedir.'_bak', LOGLEVEL_DEBUG);
							$app->system->rename($homedir,$homedir.'_bak');
						}

						// Move old directory to new path
						$app->system->rename($homedir_old,$homedir);
						$app->file->mkdirs($homedir, '0750');
						$app->system->chown($homedir,$data['new']['puser']);
						$app->system->chgrp($homedir,$data['new']['pgroup']);
					} else {
						if(!is_dir($homedir)){
							if(!is_dir($data['new']['dir'].'/home')){
								$app->file->mkdirs($data['new']['dir'].'/home', '0755');
								$app->system->chown($data['new']['dir'].'/home','root');
								$app->system->chgrp($data['new']['dir'].'/home','root');
							}
							$app->file->mkdirs($homedir, '0750');
							$app->system->chown($homedir,$data['new']['puser']);
							$app->system->chgrp($homedir,$data['new']['pgroup']);
						}
					}

					$app->system->usermod($data['old']['username'], 0, $app->system->getgid($data['new']['pgroup']), ($data['new']['chroot'] == 'jailkit' ? '' : $homedir), $data['new']['shell'], $data['new']['password'], $data['new']['username']);
					$app->log("Updated shelluser: ".$data['old']['username'], LOGLEVEL_DEBUG);
					$this->_set_account_expiry($data['new']);

					// call the ssh-rsa update function, the jailkit plugin writes the keys of a jailkit user into the jail
					$app->uses("getconf");
					$this->data = $data;
					if($data['new']['chroot'] != 'jailkit') $this->_setup_ssh_rsa();

					//* the files in the home directory (with jailkit the home directory in the jail) are written as the website user
					$home_user = $data['new']['puser'];
					$user_home = $data['new']['dir'].'/home/'.$data['new']['username'];

					//* Create .bash_history file
					if(!is_file($user_home.'/.bash_history')) {
						$app->system->touch($user_home.'/.bash_history', false, $home_user);
						$app->system->chmod($user_home.'/.bash_history', 0600, false, $home_user);
					}

					//* Create .profile file, an existing one keeps the changes of the user
					if(!is_file($user_home.'/.profile')) {
						$app->system->touch($user_home.'/.profile', false, $home_user);
						$app->system->chmod($user_home.'/.profile', 0644, false, $home_user);
						$profile_content = "if [ -f ~/.bashrc ]
then
	. ~/.bashrc
fi

";
						$app->system->file_put_contents($user_home.'/.profile', $profile_content, false, $home_user);
					}


					//* Create the .bashrc.d directory for ease of use and a more customisable bashrc environment
					if(!is_dir($user_home.'/.bashrc.d')){
						$app->system->mkdir($user_home.'/.bashrc.d', false, 0750, false, $home_user);
						$app->system->chmod($user_home.'/.bashrc.d', 0750, false, $home_user);
					}

					//* Specified in FHS 3.0, https://refspecs.linuxfoundation.org/FHS_3.0/index.html
					//* Supported by Systemd/XDG, provides binaries via user ~/.local/bin directory and PATH
					if(!is_dir($user_home.'/.local/bin')){
						$app->system->mkdir($user_home.'/.local/bin', false, 0750, true, $home_user);
						$app->system->chmod($user_home.'/.local', 0750, false, $home_user);
						$app->system->chmod($user_home.'/.local/bin', 0750, false, $home_user);
					}

					if($data['new']['chroot'] != 'jailkit') {
						$this->_setup_shell_php();
					}
					//* Add webfolder protection again
					$app->system->web_folder_protection($web['document_root'], true);
				} else {
					// The user does not exist, so we insert it now
					$this->insert($event_name, $data);
				}
			} else {
				$app->log("UID = $uid for shelluser:".$data['new']['username']." not allowed.", LOGLEVEL_ERROR);
			}
		} else {
			$app->log("Skipping update for user:".$data['new']['username'].", parent user ".$data['new']['puser']." does not exist.", LOGLEVEL_WARN);
		}
	}

	function delete($event_name, $data) {
		global $app, $conf;

		$app->uses('system,getconf,services');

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

		if($app->system->is_user($data['old']['username'])) {
			// Get the UID of the user
			$userid = intval($app->system->getuid($data['old']['username']));
			if($userid > $this->min_uid) {
				$web = $app->db->queryOneRecord("SELECT * FROM web_domain WHERE domain_id = ?", $data['old']['parent_domain_id']);

				// check if we have to delete the dir
				$check = $app->db->queryOneRecord('SELECT shell_user_id FROM `shell_user` WHERE `dir` = ?', $data['old']['dir']);
				if(!$check && is_dir($data['old']['dir'])) {

					$app->system->web_folder_protection($web['document_root'], false);

					// delete dir
					if($data['new']['chroot'] == 'jailkit') {
						$homedir = $data['old']['dir'];
					} else {
						$homedir = $data['old']['dir'].'/home/'.$data['old']['username'];
					}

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

				// We delete only non jailkit users, jailkit users will be deleted by the jailkit plugin.
				if ($data['old']['chroot'] != "jailkit") {
					$command = 'killall -u ? ; userdel -f ? > /dev/null 2>&1';
					$app->system->exec_safe($command, $data['old']['username'], $data['old']['username']);
					$app->log("Deleted shelluser: ".$data['old']['username'], LOGLEVEL_DEBUG);
				}

			} else {
				$app->log("UID = $userid for shelluser:".$data['old']['username']." not allowed.", LOGLEVEL_ERROR);
			}
		} else {
			$app->log("User:".$data['new']['username']." does not exist in in /etc/passwd, skipping delete.", LOGLEVEL_WARN);
		}

	}

	//* An inactive user gets an expired account, so no login works (also not with a key); an active one has no expiry date
	private function _set_account_expiry($user) {
		global $app;
		$app->system->exec_safe('usermod -e ? -- ? 2>/dev/null', $user['active'] == 'y' ? '' : '1', $user['username']);
	}

	private function _setup_ssh_rsa() {
		global $app, $conf;
		$app->log("ssh-rsa setup shelluser_base", LOGLEVEL_DEBUG);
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
		//$sshrsa = $this->data['new']['ssh_rsa'];
		$sshrsa = '';
		$ssh_users = $app->db->queryAllRecords("SELECT ssh_rsa FROM shell_user WHERE parent_domain_id = ?", $this->data['new']['parent_domain_id']);
		if(is_array($ssh_users)) {
			foreach($ssh_users as $sshu) {
				if($sshu['ssh_rsa'] != '') $sshrsa .= "\n".$sshu['ssh_rsa'];
			}
		}
		$sshrsa = trim($sshrsa);
		$usrdir = $this->data['new']['dir'];
		//* Home directory of the new shell user
		if($this->data['new']['chroot'] != 'jailkit') {
			$usrdir = $this->data['new']['dir'].'/home/'.$this->data['new']['username'];
		}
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
		if ($userkey == '' && $id > 0){
			//Generate ssh-rsa-keys
			$app->uses('functions');
			$app->functions->generate_ssh_key($id, $username);
			$app->log("ssh-rsa keypair generated for ".$username, LOGLEVEL_DEBUG);
		};

		//* the key file is read and written as the website user
		$ssh_user = $this->data['new']['puser'];

		if (!file_exists($sshkeys)){
			// add the keys of the authorized_keys template (server setting, empty: none)
			if(!is_dir($sshdir)) $app->system->mkdir($sshdir, false, 0700, true, $ssh_user);
			$app->system->chmod($sshdir, 0700, false, $ssh_user);
			$jailkit_config = $app->getconf->get_server_config($conf['server_id'], 'jailkit');
			$authorized_keys_template = (string)($jailkit_config['jailkit_chroot_authorized_keys_template'] ?? '');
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
				if ($k !== false) {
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
			$home_php = $web_docroot . '/home/' . $this->data['new']['username'] . '/.local/bin/php';
		} elseif ($used_os_type == "redhat") {
			$tpl->newTemplate("bashrc_user_redhat.master");
			$home_php = $web_docroot . '/home/' . $this->data['new']['username'] . '/.local/bin/php';
		} else {
			$tpl->newTemplate("bashrc_user_generic.master");
			$home_php = $web_docroot . '/home/' . $this->data['new']['username'] . '/.local/bin/php';
		}

		// Predefine some template vars
		$tpl->setVar('jailkit_chroot', 'n');
		$tpl->setVar('domain', $this->web['domain']);

		$php_binary_path = $this->web['php_cli_binary'] ? $this->web['php_cli_binary'] : '/usr/bin/php';
		$php_bin_dir = dirname($php_binary_path);


		$bashrc = $this->web['document_root'] . '/home/' . $this->data['new']['username'] . '/.bashrc';

		//* written as the website user, an existing file is replaced
		$app->system->file_put_contents($bashrc, $tpl->grab(), false, $this->data['new']['puser']);

		$app->log("Added bashrc script: " . $bashrc, LOGLEVEL_DEBUG);

		unset($tpl);

		if(($this->web['server_php_id'] > 0) && empty($this->web['php_cli_binary'])) {
			$app->log("The PHP cli binary is not set for the selected PHP version. Affected web: " . $this->web['domain'], LOGLEVEL_WARN);
			return;
		}

		// Check if the web's used PHP binary exists in jail
		if(!file_exists($php_binary_path)) {

			// The configured PHP binary is not present at the expected path. Check if any other
			// PHP binary is available and use the most recent version as fallback. Only warn if
			// there is no usable PHP binary at all.
			$fallback_php = $app->system->get_newest_php_bin($this->web['document_root'] . $php_bin_dir);
			$fallback_php_bin = !empty($fallback_php) ? str_replace($this->web['document_root'], '', $fallback_php) : '';

			if(!empty($fallback_php_bin) && file_exists($fallback_php_bin)) {
				$app->system->exec_safe('sudo -u ? ln -sfn -- ? ?', $this->data['new']['puser'], $fallback_php_bin, $home_php);
				$app->log("The configured PHP cli binary " . $php_binary_path . " is not available for the web " . $this->web['domain'] . ". Using " . $fallback_php_bin . " as a fallback PHP binary instead.", LOGLEVEL_DEBUG);
			} else {
				$app->log("The PHP cli binary " . $php_binary_path . " is not available in the jail of the web " . $this->web['domain'] . " / SSH/SFTP user: " . $this->data['new']['username'] . ". Check your Jailkit setup!", LOGLEVEL_WARN);
			}

		} else {
			// Create symlink to the PHP binary
			$app->system->exec_safe('sudo -u ? ln -sfn -- ? ?', $this->data['new']['puser'], $php_binary_path, $home_php);
			$app->log("Created symlink from " . $home_php ." to PHP binary: " . $php_binary_path, LOGLEVEL_DEBUG);
		}
	}

} // end class

?>
