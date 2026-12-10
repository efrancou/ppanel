<?php

/*
Copyright (c) 2026, Till Brehm, ISPConfig UG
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
$app->auth->check_module_permissions('admin');
if(!$app->auth->is_admin()) die('Allowed for administrators only.');

$app->uses('tpl,getconf');

$app->tpl->newTemplate('listpage.tpl.htm');
$app->tpl->setInclude('content_tpl', 'templates/security_check.htm');

$lng_file = 'lib/lang/'.$app->functions->check_language($_SESSION['s']['language']).'_security_check.lng';
include $lng_file;

$sites_config = $app->getconf->get_global_config('sites');
$security_config = $app->getconf->get_security_config('permissions');

/*
 * The checks: the query returns the affected records in the column "name" (an optional filter keeps only the records it returns true for), a check that is not active shows OK.
 * Texts in the language file: <key>_txt (title) and <key>_desc_txt (what it means and what to do).
 */
$checks = array(
	'php_fpm_tcp' => array(
		'active' => true,
		'sql' => "SELECT CONCAT(d.domain, ' (', IFNULL(s.server_name, d.server_id), ')') AS name FROM web_domain d LEFT JOIN server s ON s.server_id = d.server_id WHERE d.type IN ('vhost', 'vhostsubdomain', 'vhostalias') AND d.php IN ('php-fpm', 'hhvm') AND d.php_fpm_use_socket = 'n' ORDER BY d.domain"
	),
	'reseller_options' => array(
		'active' => (isset($sites_config['reseller_can_use_options']) && $sites_config['reseller_can_use_options'] == 'y'),
		'sql' => "SELECT username AS name FROM client WHERE limit_client != 0 ORDER BY username"
	),
	'remote_user_any_ip' => array(
		'active' => (isset($security_config['remote_api_allowed']) && $security_config['remote_api_allowed'] == 'yes'),
		'sql' => "SELECT remote_username AS name FROM remote_user WHERE remote_access = 'y' AND TRIM(IFNULL(remote_ips, '')) = '' ORDER BY remote_username"
	),
	'old_password_hash' => array(
		'active' => true,
		'sql' => "SELECT CONCAT(?, ' ', username) AS name FROM sys_user WHERE passwort NOT LIKE '\$%' AND passwort != '' UNION ALL SELECT CONCAT(?, ' ', remote_username) FROM remote_user WHERE remote_password NOT LIKE '\$%' AND remote_password != '' ORDER BY name",
		'params' => array($wb['old_hash_panel_user_txt'], $wb['old_hash_remote_user_txt'])
	),
	'orphaned_records' => array(
		'active' => true,
		'sql' => "SELECT CONCAT(?, ' ', c.domain) AS name FROM web_domain c LEFT JOIN web_domain p ON p.domain_id = c.parent_domain_id WHERE c.type != 'vhost' AND p.domain_id IS NULL
			UNION ALL SELECT CONCAT(?, ' ', s.username) FROM shell_user s LEFT JOIN web_domain p ON p.domain_id = s.parent_domain_id WHERE p.domain_id IS NULL
			UNION ALL SELECT CONCAT(?, ' ', f.username) FROM ftp_user f LEFT JOIN web_domain p ON p.domain_id = f.parent_domain_id WHERE p.domain_id IS NULL ORDER BY name",
		'params' => array($wb['orphaned_domain_txt'], $wb['orphaned_shell_user_txt'], $wb['orphaned_ftp_user_txt'])
	),
	'private_slave_master' => array(
		'active' => true,
		'sql' => "SELECT CONCAT(d.origin, ' (', c.username, ')') AS name, d.ns FROM dns_slave d JOIN sys_group g ON g.groupid = d.sys_groupid JOIN client c ON c.client_id = g.client_id ORDER BY d.origin",
		//* a primary server address that is not public
		'filter' => function($rec) {
			foreach(explode(',', (string)$rec['ns']) as $ip) {
				$ip = trim($ip);
				if(filter_var($ip, FILTER_VALIDATE_IP) && !filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) return true;
			}
			return false;
		}
	),
);

$results = array();
foreach($checks as $key => $check) {
	$items = array();
	if($check['active']) {
		$params = isset($check['params']) ? $check['params'] : array();
		$records = $app->db->queryAllRecords($check['sql'], ...$params);
		if(is_array($records)) {
			foreach($records as $rec) {
				if(!isset($check['filter']) || $check['filter']($rec)) $items[] = array('name' => $rec['name']);
			}
		}
	}
	$results[] = array('title' => $wb[$key.'_txt'], 'description' => $wb[$key.'_desc_txt'], 'ok' => empty($items) ? 1 : 0, 'items' => $items);
}
$app->tpl->setLoop('checks', $results);

$app->tpl->setVar($wb);

$app->tpl_defaults();
$app->tpl->pparse();
?>
