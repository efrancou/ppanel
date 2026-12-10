<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$vm_id = 1;

remote_call('openvz_vm_start', array('session_id' => $session_id, 'vm_id' => $vm_id));
echo "The start of the virtual server is queued.\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
