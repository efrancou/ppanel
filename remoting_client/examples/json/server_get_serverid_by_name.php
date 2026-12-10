<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$server_name = 'server1.example.com';

$server = remote_call('server_get_serverid_by_name', array('session_id' => $session_id, 'server_name' => $server_name));
print_r($server);

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
