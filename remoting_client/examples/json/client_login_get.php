<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$username = 'exampleclient';
$password = 'Example-Pass-123';
$remote_ip = '192.0.2.1';

$user = remote_call('client_login_get', array('session_id' => $session_id, 'username' => $username, 'password' => $password, 'remote_ip' => $remote_ip));
print_r($user);

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
