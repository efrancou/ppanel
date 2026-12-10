<?php

/*
Copyright (c) 2017, Florian Schaal, schaal @it UG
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


// The purpose of this plugin is to handle the server/plugins-enabled folder

class server_services_plugin {

	var $plugin_name = 'server_services_plugin';
	var $class_name = 'server_services_plugin';

	var $services = array('mail_server', 'web_server', 'dns_server', 'db_server', 'vserver_server', 'xmpp_server');

	var $mail_plugins = array('getmail_plugin', 'mail_plugin', 'mail_plugin_dkim', 'mailman_plugin', 'postfix_filter_plugin', 'postfix_server_plugin', 'rspamd_plugin');
	var $courier_plugins = array('maildrop_plugin');
	var $dovecot_plugins = array('maildeliver_plugin');

	var $web_plugins = array('apps_vhost_plugin', 'aps_plugin', 'cron_plugin', 'cron_jailkit_plugin', 'ftpuser_base_plugin', 'pureftpd_sni_plugin', 'shelluser_base_plugin', 'shelluser_jailkit_plugin', 'webserver_plugin', 'z_php_fpm_incron_reload_plugin');
	var $apache_plugins = array('apache2_plugin');
	var $nginx_plugins = array('nginx_plugin');

	var $bind_plugins = array('bind_plugin');
	var $powerdns_plugins = array('powerdns_plugin');

	var $db_plugins = array('mysql_clientdb_plugin', 'postgresql_clientdb_plugin');

	var $openvz_plugins = array('openvz_plugin');

	var $xmpp_plugins = array('xmpp_plugin');

	var $modules = array('mail_server' => 'mail_module', 'web_server' => 'web_module', 'dns_server' => 'dns_module', 'db_server' => 'database_module', 'vserver_server' => 'vm_module', 'xmpp_server' => 'xmpp_module');

	function onInstall() {

		return true;

	}

	function onLoad() {
		global $app;

		$app->plugins->registerEvent('server_insert', 'server_services_plugin', 'insert');
		$app->plugins->registerEvent('server_update', 'server_services_plugin', 'update');
		//* No server_delete handler: the enabled plugins stay as they are when the record of the server is deleted

	}

	function insert($event_name, $data) {

		$this->update($event_name, $data);

	}

	function update($event_name, $data) {
		global $app, $conf;

		$app->uses('getconf');
		$old_services = array();
		$new_services = array();
		foreach($this->services as $service) {
			$old_services[$service] = $data['old'][$service];
			$new_services[$service] = $data['new'][$service];
		}
		$changed_services=array_diff_assoc($new_services,$old_services);
		foreach($changed_services as $service => $value) {
			$plugins = array();
			switch($service) {
				case 'mail_server':
        			$config = $app->getconf->get_server_config($conf['server_id'], 'mail');
					$plugins = @($config['pop3_imap_daemon'] == 'dovecot')?$this->dovecot_plugins:$this->courier_plugins;
					$plugins = array_merge($plugins, $this->mail_plugins);
				break;
				case 'web_server':
        			$config = $app->getconf->get_server_config($conf['server_id'], 'web');
					$plugins = @($config['server_type'] == 'apache')?$this->apache_plugins:$this->nginx_plugins;
					$plugins = array_merge($plugins, $this->web_plugins);
				break;
				case 'dns_server':
        			$config = $app->getconf->get_server_config($conf['server_id'], 'dns');
					$plugins = @(isset($config['bind_user']))?$this->bind_plugins:$this->powerdns_plugins;
				break;
				case 'db_server':
					$plugins = $this->db_plugins;
				break;
				case 'vserver_server':
					//* The OpenVZ plugin is enabled only on an OpenVZ host
					if($value == 0 || @file_exists('/proc/vz/version')) $plugins = $this->openvz_plugins;
				break;
				case 'xmpp_server':
					$plugins = $this->xmpp_plugins;
				break;
			}
			$this->change_state('mods', array($this->modules[$service]), $value);
			$this->change_state('plugins', $plugins, $value);
			if($value == 1) $app->log('The server service '.$service.' was enabled, run ispconfig_update.sh with "reconfigure services" to configure its services.', LOGLEVEL_WARN);
		}

	}

	//* Enables ($value 1) or disables ($value 0) the modules ($type mods) or plugins ($type plugins) in $names
	function change_state($type, $names, $value) {
		global $app, $conf;

		$enabled_dir = $conf['rootpath'].'/'.$type.'-enabled/';
		$available_dir = $conf['rootpath'].'/'.$type.'-available/';

		foreach($names as $name) {
			$file = $name.'.inc.php';
			if($value == 0 && is_link($enabled_dir.$file)) { //* disable
				if(@unlink($enabled_dir.$file)) $app->modules->stop_after_entry = true;
				else $app->log('Unable to disable '.$name.', the link '.$enabled_dir.$file.' can not be removed.', LOGLEVEL_ERROR);
			}
			if($value == 1 && is_file($available_dir.$file) && !is_link($enabled_dir.$file)) { //* enable
				if(@symlink($available_dir.$file, $enabled_dir.$file)) $app->modules->stop_after_entry = true;
				else $app->log('Unable to enable '.$name.', the link '.$enabled_dir.$file.' can not be created.', LOGLEVEL_ERROR);
			}
		}

	}
	
} // end class



?>
