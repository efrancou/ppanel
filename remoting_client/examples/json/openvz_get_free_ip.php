<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$server_id = 1;

$free_ip = remote_call('openvz_get_free_ip', array('session_id' => $session_id, 'server_id' => $server_id));
print_r($free_ip);

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
