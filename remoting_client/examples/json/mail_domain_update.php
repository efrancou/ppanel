<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$client_id = 1;
$primary_id = 1;
$params = array(
	'relay_host' => '[mail.example.net]:587', // empty or next hops: host, [host] or [IPv6 address], each with an optional :port, separated by commas
	'relay_user' => 'example',
	'relay_pass' => 'Example-Pass-123'
);

$affected_rows = remote_call('mail_domain_update', array('session_id' => $session_id, 'client_id' => $client_id, 'primary_id' => $primary_id, 'params' => $params));
echo "Changed records: $affected_rows\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
