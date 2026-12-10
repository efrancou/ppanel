<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$primary_id = 1;
$status = 'inactive';

$changed = remote_call('dns_zone_set_status', array('session_id' => $session_id, 'primary_id' => $primary_id, 'status' => $status));
echo "Changed: $changed\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
