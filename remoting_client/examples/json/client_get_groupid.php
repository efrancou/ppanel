<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$client_id = 1;

$group_id = remote_call('client_get_groupid', array('session_id' => $session_id, 'client_id' => $client_id));
echo "Group ID: $group_id\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
