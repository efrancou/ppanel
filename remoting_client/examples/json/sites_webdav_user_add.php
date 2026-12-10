<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$client_id = 1;
$params = array(
	'server_id' => 1,
	'parent_domain_id' => 1, // the ID of the website
	'username' => 'exampledav', // letters, digits, '_', '.', '-' and '@', up to 64 characters, unique
	'password' => 'Example-Pass-123',
	'dir' => 'files', // folder in the webdav folder of the website: letters, digits, '_', '-' and '.', not starting with a dot, up to 64 characters
	'active' => 'y'
);

$webdav_user_id = remote_call('sites_webdav_user_add', array('session_id' => $session_id, 'client_id' => $client_id, 'params' => $params));
echo "WebDAV user ID: $webdav_user_id\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
