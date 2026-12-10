<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$primary_id = 1;
$params = array(
	'main_domain' => 'example.com',
	'main_location' => 'app', // '' for the document root
	'license' => 'on',
	'main_database_password' => 'Example-Pass-123',
	'admin_name' => 'admin', // settings of the package: their SettingID and value
	'admin_password' => 'Example-Pass-123',
	'admin_email' => 'info@example.com'
);

$instance_id = remote_call('sites_aps_install_package', array('session_id' => $session_id, 'primary_id' => $primary_id, 'params' => $params));
echo "APS instance ID: $instance_id\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
