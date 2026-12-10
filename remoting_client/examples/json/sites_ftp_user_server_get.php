<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$ftp_user = 'exampleftp';

$server = remote_call('sites_ftp_user_server_get', array('session_id' => $session_id, 'ftp_user' => $ftp_user));
print_r($server);

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
