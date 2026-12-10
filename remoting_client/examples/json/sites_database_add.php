<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$client_id = 1;
$params = array(
	'server_id' => 1,
	'parent_domain_id' => 1,
	'type' => 'mysql', // 'mysql' or 'postgresql'
	'database_name' => 'exampledb',
	'database_user_id' => 1,
	'database_ro_user_id' => 0, // 0: no read-only user
	'database_quota' => -1, // MB, -1: unlimited
	'database_charset' => 'utf8mb4', // '', 'latin1', 'utf8' or 'utf8mb4'
	'remote_access' => 'n',
	'remote_ips' => '', // IP addresses and host names, separated by commas
	'backup_interval' => 'none', // 'none', 'daily', 'weekly' or 'monthly'
	'backup_copies' => 1,
	'active' => 'y'
);

$database_id = remote_call('sites_database_add', array('session_id' => $session_id, 'client_id' => $client_id, 'params' => $params));
echo "Database ID: $database_id\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
