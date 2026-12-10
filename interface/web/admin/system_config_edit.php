<?php
/*
Copyright (c) 2008-2010, Till Brehm, projektfarm Gmbh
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


/******************************************
* Begin Form configuration
******************************************/

$tform_def_file = "form/system_config.tform.php";

/******************************************
* End Form configuration
******************************************/

require_once '../../lib/config.inc.php';
require_once '../../lib/app.inc.php';

//* Check permissions for module
$app->auth->check_module_permissions('admin');
$app->auth->check_security_permissions('admin_allow_system_config');

if(!$app->auth->is_admin()) die('Allowed for administrators only.');

// Loading classes
$app->uses('tpl,tform,tform_actions');
$app->load('tform_actions');

class page_action extends tform_actions {

	//var $_js_changed = false;

	function onShowEdit() {
		global $app, $conf;

		if($_SESSION["s"]["user"]["typ"] != 'admin') die('This function needs admin privileges');

		if($app->tform->errorMessage == '') {
			$app->uses('ini_parser,getconf');

			$section = $this->active_tab;
			$server_id = $this->id;

			$this->dataRecord = $app->getconf->get_global_config($section);
			if (is_null($this->dataRecord)) {
				$this->dataRecord = array();
			}
		} else {
			//* show the posted values again, as in tform_actions::onShowEdit()
			$this->dataRecord = $app->tform->encode($this->dataRecord, $this->active_tab, false);
		}

		$record = $app->tform->getHTML($this->dataRecord, $this->active_tab, 'EDIT');

		$record['warning'] = $app->tform->lng('warning');
		$record['id'] = $this->id;
		$app->tpl->setVar($record);
	}

	function onShowEnd() {
		global $app, $conf;

		// available dashlets
		$available_dashlets_txt = '';
		$handle = @opendir(ISPC_WEB_PATH.'/dashboard/dashlets');
		while ($file = @readdir($handle)) {
			if ($file != '.' && $file != '..' && !is_dir(ISPC_WEB_PATH.'/dashboard/dashlets/'.$file)) {
				$available_dashlets_txt .= '<a href="javascript:void(0);" class="addPlaceholder '.substr($file, 0, -4).'">['.substr($file, 0, -4).']</a>';
			}
		}

		if($available_dashlets_txt == '') $available_dashlets_txt = '------';
		$app->tpl->setVar("available_dashlets_txt", $available_dashlets_txt);

		// Logo
		$sys_ini = $app->db->queryOneRecord("SELECT * FROM sys_ini WHERE sysini_id = ?", $this->id);
		if($sys_ini['custom_logo'] != ''){
			$logo = '<img src="'.$sys_ini['custom_logo'].'" />&nbsp;&nbsp;<a href="#" class="btn btn-default formbutton-danger formbutton-narrow" style="margin:5px" id="del_custom_logo"><span class="icon icon-delete"></span></a>';
		} else {
			$logo = '<img src="'.$sys_ini['default_logo'].'" />';
		}
		$default_logo = '<img src="'.$sys_ini['default_logo'].'" />';
		$app->tpl->setVar("used_logo", $logo);
		$app->tpl->setVar("default_logo", $default_logo);

		parent::onShowEnd();
	}

	function onSubmit() {
		global $app;

		$app->uses('ini_parser,getconf');

		$section = $app->tform->getCurrentTab();

		$server_config_array = $app->getconf->get_global_config_raw();
		$app->tform->stored_values = array_map('stripslashes', $server_config_array[$section] ?? array());
		$new_config = $app->tform->encode($this->dataRecord, $section);
		if($section == 'mail') {
			if((!isset($new_config['server_sender_mail']) || $new_config['server_sender_mail'] == '') && !empty($new_config['admin_mail'])) {
				$new_config['server_sender_mail'] = $new_config['admin_mail'];
				$this->dataRecord['server_sender_mail'] = $new_config['admin_mail'];
			}
			if($new_config['smtp_pass'] == '') $new_config['smtp_pass'] = $server_config_array['mail']['smtp_pass'];
			if($new_config['smtp_enabled'] == 'y' && ($new_config['admin_mail'] == '' || $new_config['admin_name'] == '')) {
				$app->tform->errorMessage .= $app->tform->lng("smtp_missing_admin_mail_txt");
			}
		}

		//* vhost subdomains and alias domains can not be disabled while such websites exist
		if($section == 'sites') {
			foreach(array('vhost_subdomains' => 'vhostsubdomain', 'vhost_aliasdomains' => 'vhostalias') as $key => $type) {
				if((!isset($new_config[$key]) || $new_config[$key] != 'y') && isset($server_config_array['sites'][$key]) && $server_config_array['sites'][$key] == 'y') {
					$check = $app->db->queryOneRecord("SELECT COUNT(*) as `cnt` FROM `web_domain` WHERE `type` = ?", $type);
					if($check['cnt'] > 0) $app->tform->errorMessage .= $app->tform->lng($key.'_note_txt')."<br />";
				}
			}
		}

		//* The checkboxes of the CA form save Y or N
		if($section == 'dns_ca' && isset($_GET['action']) && $_GET['action'] == 'save') {
			foreach(array('ca_wildcard', 'active') as $key) {
				if(isset($_POST[$key]) && (!is_string($_POST[$key]) || !in_array(strtoupper($_POST[$key]), array('Y', 'N'), true))) {
					$app->tform->errorMessage .= sprintf($app->lng('err_invalid_option'), $app->tform->lng($key.'_txt'))."<br />";
				}
			}
			//* the issuer domain of the CA goes into the CAA records
			if(!isset($_POST['ca_issue']) || !is_string($_POST['ca_issue']) || !preg_match('/^(?:[a-z0-9-]{1,63}\.)+[a-z0-9-]{2,63}$/iD', $_POST['ca_issue'])) {
				$app->tform->errorMessage .= sprintf($app->lng('err_invalid_option'), $app->tform->lng('ca_issue_txt'))."<br />";
			}
		}

		parent::onSubmit();
	}

	function onUpdateSave($sql) {
		global $app, $conf;

		if($_SESSION["s"]["user"]["typ"] != 'admin') die('This function needs admin privileges');
		$app->uses('ini_parser,getconf');

		$section = $app->tform->getCurrentTab();

		//* Tabs without fields (e.g. the CA list) have no section in sys_ini
		if(empty($app->tform->formDef['tabs'][$section]['fields'])) return;

		// Use the raw (escaped) config as base, the modified array is written back to the database below.
		$server_config_array = $app->getconf->get_global_config_raw();

		foreach($app->tform->formDef['tabs'][$section]['fields'] as $key => $field) {
			if ($field['formtype'] == 'CHECKBOX') {
				if($this->dataRecord[$key] == '') {
					// if a checkbox is not set, we set it to the unchecked value
					$this->dataRecord[$key] = $field['value'][0];
				}
			}
		}

		/*
		if((isset($this->dataRecord['use_loadindicator']) && $this->dataRecord['use_loadindicator'] != $server_config_array[$section]['use_loadindicator']) || (isset($this->dataRecord['use_combobox']) && $this->dataRecord['use_combobox'] != $server_config_array[$section]['use_combobox'])){
			$this->_js_changed = true;
		}
		*/

		$new_config = $app->tform->encode($this->dataRecord, $section);
		
		//* Client websites created by an admin user, through the remote API or before added_by was stored
		$protection_where = "(`added_by` IS NULL OR `added_by` = '' OR `added_by` IN (SELECT `username` FROM `sys_user` WHERE `typ` = 'admin')) AND `sys_groupid` IN (SELECT `groupid` FROM `sys_group` WHERE `client_id` > 0)";
		if($section == 'sites' && $new_config['client_protection'] != 'y' && $server_config_array['sites']['client_protection'] == 'y') {
		  $app->db->query("UPDATE `web_domain` SET `sys_userid` = (select `userid` FROM `sys_user` WHERE `default_group` = `web_domain`.`sys_groupid`), `sys_perm_group` = 'riud' WHERE " . $protection_where);
		} elseif($section == 'sites' && $new_config['client_protection'] != 'n' && $server_config_array['sites']['client_protection'] == 'n') {
			$app->db->query("UPDATE `web_domain` SET `sys_userid` = 1, `sys_perm_group` = 'ru' WHERE " . $protection_where);
		}
		
		if($section == 'sites' && $new_config['vhost_subdomains'] != 'y' && $server_config_array['sites']['vhost_subdomains'] == 'y') {
			// check for existing vhost subdomains, if found the mode cannot be disabled
			$check = $app->db->queryOneRecord("SELECT COUNT(*) as `cnt` FROM `web_domain` WHERE `type` = 'vhostsubdomain'");
			if($check['cnt'] > 0) {
				$new_config['vhost_subdomains'] = 'y';
			}
		} elseif($section == 'mail') {
			if($new_config['smtp_pass'] == '') $new_config['smtp_pass'] = $server_config_array['mail']['smtp_pass'];
		} elseif($section == 'misc' && $new_config['session_timeout'] != $server_config_array['misc']['session_timeout']) {
			$app->conf('interface', 'session_timeout', intval($new_config['session_timeout']));
		}
		if($section == 'sites' && $new_config['vhost_aliasdomains'] != 'y' && $server_config_array['sites']['vhost_aliasdomains'] == 'y') {
			// check for existing vhost aliasdomains, if found the mode cannot be disabled
			$check = $app->db->queryOneRecord("SELECT COUNT(*) as `cnt` FROM `web_domain` WHERE `type` = 'vhostalias'");
			if($check['cnt'] > 0) {
				$new_config['vhost_aliasdomains'] = 'y';
			}
		}
		$domain_module_switched_on = ($section == 'domains' && (!isset($server_config_array['domains']['use_domain_module']) || $server_config_array['domains']['use_domain_module'] != 'y') && $new_config['use_domain_module'] == 'y');
		$server_config_array[$section] = $new_config;
		$server_config_str = $app->ini_parser->get_ini_string($server_config_array);

		if($conf['demo_mode'] != true) $app->db->datalogUpdate('sys_ini', array("config" => $server_config_str), 'sysini_id', 1);

		/*
		 * If we should use the domain-module, we have to insert all existing domains into the table
		 * (only when it is switched on; existing entries are kept, the first source wins for new ones)
		 */
		if ($domain_module_switched_on){
			$sql = "INSERT IGNORE INTO domain (sys_userid, sys_groupid, sys_perm_user, sys_perm_group, sys_perm_other, domain ) " .
				"SELECT sys_userid, sys_groupid, sys_perm_user, sys_perm_group, sys_perm_other, TRIM(TRAILING '.' FROM origin) " .
				"FROM dns_soa";
			$app->db->query($sql);
			$sql = "INSERT IGNORE INTO domain (sys_userid, sys_groupid, sys_perm_user, sys_perm_group, sys_perm_other, domain ) " .
				"SELECT sys_userid, sys_groupid, sys_perm_user, sys_perm_group, sys_perm_other, domain " .
				"FROM web_domain WHERE type NOT IN ('subdomain','vhostsubdomain')";
			$app->db->query($sql);
			$sql = "INSERT IGNORE INTO domain (sys_userid, sys_groupid, sys_perm_user, sys_perm_group, sys_perm_other, domain ) " .
				"SELECT sys_userid, sys_groupid, sys_perm_user, sys_perm_group, sys_perm_other, domain " .
				"FROM mail_domain";
			$app->db->query($sql);
		}

		//die(print_r($_FILES));
		// Logo
		/*
		if(isset($_FILES['file']['name']) && is_uploaded_file($_FILES['file']['tmp_name'])){
			//print_r($_FILES);

			$path= $_FILES['file']['tmp_name'];
			$type = pathinfo($path, PATHINFO_EXTENSION);
			$data = file_get_contents($path);
			$base64 = 'data:image/' . $type . ';base64,' . base64_encode($data);
			$app->db->query("UPDATE sys_ini SET custom_logo = ? WHERE sysini_id = ?", $base64, $this->id);
		}*/

		// Maintenance mode
		if($server_config_array['misc']['maintenance_mode'] == 'y'){
			$app->db->query("DELETE FROM sys_session WHERE session_id != ?", $app->session->hash_id(session_id()));
		}
	}
}

$app->tform_actions = new page_action;
$app->tform_actions->onLoad();


?>
