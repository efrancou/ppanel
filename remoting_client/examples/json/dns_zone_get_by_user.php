<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$client_id = 1;
$server_id = 1;

$zones = remote_call('dns_zone_get_by_user', array('session_id' => $session_id, 'client_id' => $client_id, 'server_id' => $server_id));
print_r($zones);

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
