<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$server_id = 1;

$jobqueue_count = remote_call('monitor_jobqueue_count', array('session_id' => $session_id, 'server_id' => $server_id));
echo "Pending changes: $jobqueue_count\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
