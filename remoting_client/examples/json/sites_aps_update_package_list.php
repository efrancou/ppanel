<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

$result = remote_call('sites_aps_update_package_list', array('session_id' => $session_id));
echo 'Result: ' . var_export($result, true) . "\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
