<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$client_id = 1;
$assigned_template_id = 1;

$affected_rows = remote_call('client_template_additional_delete', array('session_id' => $session_id, 'client_id' => $client_id, 'assigned_template_id' => $assigned_template_id));
echo "Removed assignments: $affected_rows\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
