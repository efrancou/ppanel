<?php
/**
 * server_get_all
 *
 * Lists all servers.
 *
 * Parameters:
 * - session_id: the session ID returned by login
 *
 * Returns: an array of servers with server_id and server_name.
 *
 * Notes: Needs the remote permission "Server functions".
 */

require 'soap_config.php';

$client = new SoapClient(null, $soap_options);

try {
	$session_id = $client->login($username, $password);
	echo "Logged in. Session ID: $session_id\n";

	$servers = $client->server_get_all($session_id);
	print_r($servers);

	$client->logout($session_id);
	echo "Logged out.\n";
} catch (SoapFault $e) {
	echo $client->__getLastResponse();
	die('SOAP Error: ' . $e->getMessage() . "\n");
}
