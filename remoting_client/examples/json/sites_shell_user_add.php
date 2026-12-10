<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$client_id = 1;
$params = array(
	'server_id' => 1,
	'parent_domain_id' => 1,
	'username' => 'exampleshell',
	'password' => 'Example-Pass-123',
	'chroot' => 'no', // 'no' or 'jailkit'
	'quota_size' => -1, // MB, -1: unlimited
	'active' => 'y',
	'puser' => 'web1', // system user of the website
	'pgroup' => 'client1', // system group of the website
	'shell' => '/bin/bash',
	'dir' => '/var/www/clients/client1/web1', // document root of the website or a folder below it
	'ssh_rsa' => '' // public keys, one per line
);

$shell_user_id = remote_call('sites_shell_user_add', array('session_id' => $session_id, 'client_id' => $client_id, 'params' => $params));
echo "Shell user ID: $shell_user_id\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
