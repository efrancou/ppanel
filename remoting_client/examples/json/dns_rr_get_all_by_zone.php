<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$zone_id = 1;

$records = remote_call('dns_rr_get_all_by_zone', array('session_id' => $session_id, 'zone_id' => $zone_id));
print_r($records);

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
