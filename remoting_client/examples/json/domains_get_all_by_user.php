<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$group_id = 1;

$domains = remote_call('domains_get_all_by_user', array('session_id' => $session_id, 'group_id' => $group_id));
print_r($domains);

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
