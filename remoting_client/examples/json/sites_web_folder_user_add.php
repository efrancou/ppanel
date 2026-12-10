<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$client_id = 1;
$params = array(
	'server_id' => 1,
	'web_folder_id' => 1, // the ID of the protected folder
	'username' => 'exampleuser', // letters, digits, '_', '.' and '-', up to 64 characters
	'password' => 'Example-Pass-123', // stored as hash
	'active' => 'y'
);

$folder_user_id = remote_call('sites_web_folder_user_add', array('session_id' => $session_id, 'client_id' => $client_id, 'params' => $params));
echo "Folder user ID: $folder_user_id\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
