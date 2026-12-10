<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$client_id = 1;
$params = array(
	'server_id' => 0, // 0: all database servers
	'database_user' => 'exampledbuser',
	'database_password' => 'Example-Pass-123'
);

$database_user_id = remote_call('sites_database_user_add', array('session_id' => $session_id, 'client_id' => $client_id, 'params' => $params));
echo "Database user ID: $database_user_id\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
