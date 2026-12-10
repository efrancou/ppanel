<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$client_id = 0;
$params = array(
	'server_id' => 1,
	'client_id' => 0, // 0: all clients, or the ID of the client that may use the address
	'ip_type' => 'IPv4', // 'IPv4' or 'IPv6'
	'ip_address' => '192.0.2.10', // unique
	'virtualhost' => 'y', // 'y': use the address for name based virtual hosts
	'virtualhost_port' => '80,443' // ports separated by commas
);

$ip_id = remote_call('server_ip_add', array('session_id' => $session_id, 'client_id' => $client_id, 'params' => $params));
echo "IP address ID: $ip_id\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
