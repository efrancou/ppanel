<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$client_id = 1;

$vms = remote_call('openvz_vm_get_by_client', array('session_id' => $session_id, 'client_id' => $client_id));
print_r($vms);

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
