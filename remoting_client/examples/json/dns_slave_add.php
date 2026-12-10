<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$client_id = 1;
$params = array(
	'server_id' => 1, // the ID of the DNS server
	'origin' => 'example.net.', // the zone name with a trailing dot
	'ns' => '192.0.2.53', // the IP address of the primary name server
	'xfer' => '192.0.2.53', // IP addresses or networks that may transfer the zone from this server, comma separated
	'active' => 'Y' // 'Y' or 'N'
);

$zone_id = remote_call('dns_slave_add', array('session_id' => $session_id, 'client_id' => $client_id, 'params' => $params));
echo "Secondary zone ID: $zone_id\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
