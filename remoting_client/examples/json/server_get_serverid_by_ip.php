<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$ipaddress = '192.0.2.10';

$server = remote_call('server_get_serverid_by_ip', array('session_id' => $session_id, 'ipaddress' => $ipaddress));
print_r($server);

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
