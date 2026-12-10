<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$client_id = 1;
$primary_id = 1;
$params = array(
	'data' => 'site-verification=def456'
);
$update_serial = true;

$affected_rows = remote_call('dns_txt_update', array('session_id' => $session_id, 'client_id' => $client_id, 'primary_id' => $primary_id, 'params' => $params, 'update_serial' => $update_serial));
echo "Changed records: $affected_rows\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
