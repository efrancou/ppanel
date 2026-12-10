<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$cron_id = 1;

$cron_job = remote_call('sites_cron_get', array('session_id' => $session_id, 'cron_id' => $cron_id));
print_r($cron_job);

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
