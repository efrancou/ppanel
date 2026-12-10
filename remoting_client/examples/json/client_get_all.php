<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

$client_ids = remote_call('client_get_all', array('session_id' => $session_id));
print_r($client_ids);

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
