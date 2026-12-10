<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$client_id = 1;
$params = array(
	'zone' => 1, // the ID of the DNS zone
	'name' => 'example.com.', // relative to the zone, or the full name with a trailing dot
	'data' => 'site-verification=abc123', // the text; the server writes it inside quotes, so quotes and backslashes in it are escaped (\" and \\), several strings are written as a" "b
	'ttl' => 3600, // seconds, at least 60
	'active' => 'Y' // 'Y' or 'N'
);
$update_serial = true;

$record_id = remote_call('dns_txt_add', array('session_id' => $session_id, 'client_id' => $client_id, 'params' => $params, 'update_serial' => $update_serial));
echo "Record ID: $record_id\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
