<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$origin = 'example.com';

$zone_id = remote_call('dns_zone_get_id', array('session_id' => $session_id, 'origin' => $origin));
echo "Zone ID: $zone_id\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
