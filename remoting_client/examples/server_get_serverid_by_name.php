<?php
/**
 * server_get_serverid_by_name
 *
 * Finds a server by its name.
 *
 * Parameters:
 * - session_id: the session ID returned by login
 * - server_name: the name of the server as shown in System > Servers (usually its host name)
 *
 * Returns: an array with server_id, or nothing (null) when there is no server with this name.
 *
 * Notes: Needs the remote permission "Server functions".
 */

require 'soap_config.php';

$client = new SoapClient(null, $soap_options);

try {
	$session_id = $client->login($username, $password);
	echo "Logged in. Session ID: $session_id\n";

	//* Set the function parameters.
	$server_name = 'server1.example.com';

	$server = $client->server_get_serverid_by_name($session_id, $server_name);
	print_r($server);

	$client->logout($session_id);
	echo "Logged out.\n";
} catch (SoapFault $e) {
	echo $client->__getLastResponse();
	die('SOAP Error: ' . $e->getMessage() . "\n");
}
