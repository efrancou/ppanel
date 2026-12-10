<?php
/**
 * server_get_serverid_by_ip
 *
 * Finds the server that has an IP address (System > Server IP addresses).
 *
 * Parameters:
 * - session_id: the session ID returned by login
 * - ipaddress: the IPv4 or IPv6 address
 *
 * Returns: an array with server_id, or nothing (null) when no server has this address.
 *
 * Notes: Needs the remote permission "Server functions".
 */

require 'soap_config.php';

$client = new SoapClient(null, $soap_options);

try {
	$session_id = $client->login($username, $password);
	echo "Logged in. Session ID: $session_id\n";

	//* Set the function parameters.
	$ipaddress = '192.0.2.10';

	$server = $client->server_get_serverid_by_ip($session_id, $ipaddress);
	print_r($server);

	$client->logout($session_id);
	echo "Logged out.\n";
} catch (SoapFault $e) {
	echo $client->__getLastResponse();
	die('SOAP Error: ' . $e->getMessage() . "\n");
}
