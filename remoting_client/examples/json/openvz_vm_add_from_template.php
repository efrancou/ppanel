<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$client_id = 1;
$ostemplate_id = 1;
$template_id = 1;
$override_params = array(
	'server_id' => 1,
	'hostname' => 'vm1.example.com',
	'vm_password' => 'Example-Pass-123'
);

$vm_id = remote_call('openvz_vm_add_from_template', array('session_id' => $session_id, 'client_id' => $client_id, 'ostemplate_id' => $ostemplate_id, 'template_id' => $template_id, 'override_params' => $override_params));
echo "Virtual server ID: $vm_id\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
