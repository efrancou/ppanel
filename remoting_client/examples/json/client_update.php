<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$client_id = 1;
$reseller_id = 0;
$params = array(
	'contact_name' => 'Smith',
	'telephone' => '+49 30 7654321'
);

$affected_rows = remote_call('client_update', array('session_id' => $session_id, 'client_id' => $client_id, 'reseller_id' => $reseller_id, 'params' => $params));
echo "Changed records: $affected_rows\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
