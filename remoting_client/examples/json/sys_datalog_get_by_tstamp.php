<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$tstamp = time() - 3600; // the changes of the last hour

$datalog = remote_call('sys_datalog_get_by_tstamp', array('session_id' => $session_id, 'tstamp' => $tstamp));
print_r($datalog);

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
