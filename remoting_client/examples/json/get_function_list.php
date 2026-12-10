<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

$functions = remote_call('get_function_list', array('session_id' => $session_id));
print_r($functions);

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
