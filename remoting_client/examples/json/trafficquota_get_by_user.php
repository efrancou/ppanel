<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$client_id = 1;
$lastdays = 7;

$traffic = remote_call('trafficquota_get_by_user', array('session_id' => $session_id, 'client_id' => $client_id, 'lastdays' => $lastdays));
print_r($traffic);

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
