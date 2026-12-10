<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$primary_id = 1;

$ftp_user = remote_call('sites_ftp_user_get', array('session_id' => $session_id, 'primary_id' => $primary_id));
print_r($ftp_user);

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
