<?php

/*
Copyright (c) 2007-2008, Till Brehm, projektfarm Gmbh and Oliver Vogel www.muv.com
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

require_once '../../lib/config.inc.php';
require_once '../../lib/app.inc.php';

//* Check permissions for module
$app->auth->check_module_permissions('monitor');
if(!$app->auth->is_admin()) die('Allowed for administrators only.');

$app->auth->csrf_token_check('GET');

// Loading the template
$app->uses('tpl');
$app->tpl->newTemplate("form.tpl.htm");
$app->tpl->setInclude('content_tpl', 'templates/dataloghistory_undo.htm');

require('lib/lang/'.$_SESSION['s']['language'].'_dataloghistory_undo.lng');
$app->tpl->setvar($wb);

$id = intval($_GET['id']);

$record = $app->db->queryOneRecord('SELECT * FROM sys_datalog WHERE datalog_id = ?', $id);
if(!is_array($record)) $app->error($wb['error_txt']);

//* Tables of the admin module need the same security permissions as their forms
$table_permissions = array(
	'directive_snippets' => array('admin_allow_server_config'),
	'firewall' => array('admin_allow_firewall_config'),
	'remote_user' => array('admin_allow_remote_users'),
	'server' => array('admin_allow_server_config', 'admin_allow_server_services'),
	'server_ip' => array('admin_allow_server_ip'),
	'server_ip_map' => array('admin_allow_server_ip'),
	'server_php' => array('admin_allow_server_php'),
	'sys_group' => array('admin_allow_cpuser_group'),
	'sys_ini' => array('admin_allow_system_config')
);
if(isset($table_permissions[$record['dbtable']])) {
	foreach($table_permissions[$record['dbtable']] as $permission) $app->auth->check_security_permissions($permission);
}

$dbidx = explode(':', $record['dbidx']);
$primary_key = $app->db->queryAllRecords("SHOW KEYS FROM ?? WHERE Key_name = 'PRIMARY'", $record['dbtable']);
if(count($dbidx) != 2 || !is_array($primary_key) || count($primary_key) != 1 || $primary_key[0]['Column_name'] !== $dbidx[0]) $app->error($wb['error_txt']);

$old_record = $app->db->queryOneRecord('SELECT * FROM ?? WHERE ??=?', $record['dbtable'], $dbidx[0], $dbidx[1]);

if($record['action'] === 'u') {
	if (is_array($old_record)) {
		if(!$data = unserialize(stripslashes($record['data']), ['allowed_classes' => false])) {
			$data = unserialize($record['data'], ['allowed_classes' => false]);
		}

		$new_record = $data['old'];

		$app->db->datalogUpdate($record['dbtable'], $new_record, $dbidx[0], $dbidx[1]);
		//* A changed remote user logs in again with the restored settings
		if($record['dbtable'] === 'remote_user') $app->db->query("DELETE FROM remote_session WHERE remote_userid = ?", $dbidx[1]);

		$app->tpl->setVar('success', true);
	} else {
		$app->tpl->setVar('success', false);
	}
} elseif($record['action'] === 'd') {
	if(is_array($old_record)) {
		$app->tpl->setVar('success', false);
		$app->tpl->setVar('error_txt', $wb['error_undelete_txt']);
	} else {
		if(!$data = unserialize(stripslashes($record['data']), ['allowed_classes' => false])) {
			$data = unserialize($record['data'], ['allowed_classes' => false]);
		}

		$new_record = $data['old'];

		//* The server and the group of the record must still exist
		if((!empty($new_record['server_id']) && !$app->db->queryOneRecord('SELECT server_id FROM server WHERE server_id = ?', $new_record['server_id']))
			|| (!empty($new_record['sys_groupid']) && !$app->db->queryOneRecord('SELECT groupid FROM sys_group WHERE groupid = ?', $new_record['sys_groupid']))) {
			$app->tpl->setVar('success', false);
			$app->tpl->setVar('error_txt', $wb['error_undelete_dependency_txt']);
		} else {
			$app->db->datalogInsert($record['dbtable'], $new_record, $dbidx[0]);
			$app->tpl->setVar('success', true);
		}
	}
}

$app->tpl_defaults();
$app->tpl->pparse();

?>
