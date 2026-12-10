<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$client_id = 0;
$params = array(
	'template_name' => 'Debian 12',
	'template_file' => 'debian-12-x86_64', // file name of the template cache on the server, without .tar.gz
	'server_id' => 1, // an OpenVZ server
	'allservers' => 'y', // 'y': the template is available on all OpenVZ servers
	'active' => 'y',
	'description' => ''
);

$ostemplate_id = remote_call('openvz_ostemplate_add', array('session_id' => $session_id, 'client_id' => $client_id, 'params' => $params));
echo "OS template ID: $ostemplate_id\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
