<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$params = array(
	'all_packages' => false
);

$packages = remote_call('sites_aps_available_packages_list', array('session_id' => $session_id, 'params' => $params));
print_r($packages);

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
