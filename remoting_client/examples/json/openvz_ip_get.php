<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$ip_id = 1;

$ip_record = remote_call('openvz_ip_get', array('session_id' => $session_id, 'ip_id' => $ip_id));
print_r($ip_record);

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
