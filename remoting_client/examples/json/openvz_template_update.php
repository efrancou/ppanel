<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$client_id = 0;
$template_id = 1;
$params = array(
	'ram' => 512,
	'ram_burst' => 1024
);

$affected_rows = remote_call('openvz_template_update', array('session_id' => $session_id, 'client_id' => $client_id, 'template_id' => $template_id, 'params' => $params));
echo "Changed records: $affected_rows\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
