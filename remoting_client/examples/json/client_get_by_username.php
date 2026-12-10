<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$username = 'exampleclient';

$user_record = remote_call('client_get_by_username', array('session_id' => $session_id, 'username' => $username));
print_r($user_record);

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
