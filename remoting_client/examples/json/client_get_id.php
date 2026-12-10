<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$sys_userid = 1;

$client_id = remote_call('client_get_id', array('session_id' => $session_id, 'sys_userid' => $sys_userid));
echo "Client ID: $client_id\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
