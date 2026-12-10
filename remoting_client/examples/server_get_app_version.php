<?php
/**
 * server_get_app_version
 *
 * Reads the ISPConfig version of the panel or of a server.
 *
 * Parameters:
 * - session_id: the session ID returned by login
 * - server_id: the ID of the server (optional, default 0: the version of the panel)
 *
 * Returns: an array with ispc_app_version; for a server the version of its newest monitor record.
 *
 * Notes: Needs the remote permission "Server functions".
 */

require 'soap_config.php';

$client = new SoapClient(null, $soap_options);

try {
	$session_id = $client->login($username, $password);
	echo "Logged in. Session ID: $session_id\n";

	//* Set the function parameters.
	$server_id = 1;

	$version = $client->server_get_app_version($session_id, $server_id);
	print_r($version);

	$client->logout($session_id);
	echo "Logged out.\n";
} catch (SoapFault $e) {
	echo $client->__getLastResponse();
	die('SOAP Error: ' . $e->getMessage() . "\n");
}
