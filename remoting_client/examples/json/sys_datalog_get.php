<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$datalog_id = 1;
$newer = false;

$datalog = remote_call('sys_datalog_get', array('session_id' => $session_id, 'datalog_id' => $datalog_id, 'newer' => $newer));
print_r($datalog);

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
