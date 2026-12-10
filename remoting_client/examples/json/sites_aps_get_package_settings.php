<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$primary_id = 1;

$package_settings = remote_call('sites_aps_get_package_settings', array('session_id' => $session_id, 'primary_id' => $primary_id));
print_r($package_settings);

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
