<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$client_id = 1;
$params = array(
	'server_id' => 1,
	'parent_domain_id' => 1, // the ID of the website (or of a vhost subdomain or alias domain)
	'path' => '/private/', // folder in the web folder of the website, '/': the whole website
	'active' => 'y'
);

$folder_id = remote_call('sites_web_folder_add', array('session_id' => $session_id, 'client_id' => $client_id, 'params' => $params));
echo "Folder ID: $folder_id\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
