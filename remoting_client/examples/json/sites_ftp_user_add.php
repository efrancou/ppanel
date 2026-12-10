<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$client_id = 1;
$params = array(
	'server_id' => 1,
	'parent_domain_id' => 1,
	'username' => 'exampleftp',
	'password' => 'Example-Pass-123',
	'quota_size' => -1, // MB, -1: unlimited
	'active' => 'y',
	'uid' => 'web1', // system user of the website
	'gid' => 'client1', // system group of the website
	'dir' => '/var/www/clients/client1/web1', // document root of the website or a folder below it
	'quota_files' => -1,
	'ul_ratio' => -1,
	'dl_ratio' => -1,
	'ul_bandwidth' => -1, // KB/s, -1: unlimited
	'dl_bandwidth' => -1 // KB/s, -1: unlimited
);

$ftp_user_id = remote_call('sites_ftp_user_add', array('session_id' => $session_id, 'client_id' => $client_id, 'params' => $params));
echo "FTP user ID: $ftp_user_id\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
