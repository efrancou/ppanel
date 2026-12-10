<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$client_id = 1;
$params = array(
	'zone' => 1, // the ID of the DNS zone
	'name' => '_443._tcp.www', // _port._protocol and the host, relative to the zone
	'data' => '3 1 1 0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef', // usage, selector, matching type and the hex data
	'ttl' => 3600, // seconds, at least 60
	'active' => 'Y' // 'Y' or 'N'
);
$update_serial = true;

$record_id = remote_call('dns_tlsa_add', array('session_id' => $session_id, 'client_id' => $client_id, 'params' => $params, 'update_serial' => $update_serial));
echo "Record ID: $record_id\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
