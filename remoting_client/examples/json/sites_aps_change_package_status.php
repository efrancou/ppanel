<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$primary_id = 1;
$params = array(
	'package_status' => 2 // 2: enabled, 1: locked
);

$result = remote_call('sites_aps_change_package_status', array('session_id' => $session_id, 'primary_id' => $primary_id, 'params' => $params));
echo 'Result: ' . var_export($result, true) . "\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
