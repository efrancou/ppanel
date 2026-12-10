<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$client_id = 0;
$ostemplate_id = 1;
$params = array(
	'description' => 'Debian 12 minimal'
);

$affected_rows = remote_call('openvz_ostemplate_update', array('session_id' => $session_id, 'client_id' => $client_id, 'ostemplate_id' => $ostemplate_id, 'params' => $params));
echo "Changed records: $affected_rows\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
