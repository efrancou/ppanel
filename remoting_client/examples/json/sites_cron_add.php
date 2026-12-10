<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$client_id = 1;
$params = array(
	'server_id' => 1,
	'parent_domain_id' => 1,
	'run_min' => '30',
	'run_hour' => '3',
	'run_mday' => '*',
	'run_month' => '*',
	'run_wday' => '*',
	'type' => 'url', // 'url', 'chrooted' or 'full'
	'command' => 'https://www.example.com/cron.php',
	'log' => 'n',
	'active' => 'y'
);

$cron_id = remote_call('sites_cron_add', array('session_id' => $session_id, 'client_id' => $client_id, 'params' => $params));
echo "Cron job ID: $cron_id\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
