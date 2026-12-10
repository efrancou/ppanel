<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$server_id = 1;
$section = 'server';

$server_config = remote_call('server_get', array('session_id' => $session_id, 'server_id' => $server_id, 'section' => $section));
print_r($server_config);

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
