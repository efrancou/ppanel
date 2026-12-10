<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$ostemplate_id = 1;

$ostemplate_record = remote_call('openvz_ostemplate_get', array('session_id' => $session_id, 'ostemplate_id' => $ostemplate_id));
print_r($ostemplate_record);

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
