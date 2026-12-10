<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$client_id = 1;

$databases = remote_call('sites_database_get_all_by_user', array('session_id' => $session_id, 'client_id' => $client_id));
print_r($databases);

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
