<?php
/**
 * server_get_functions
 *
 * Reads the services of a server.
 *
 * Parameters:
 * - session_id: the session ID returned by login
 * - server_id: the ID of the server
 *
 * Returns: an array with mail_server, web_server, dns_server, file_server, db_server, vserver_server,
 * proxy_server, firewall_server (1: the service is on) and mirror_server_id.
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

	$server_functions = $client->server_get_functions($session_id, $server_id);
	print_r($server_functions);

	$client->logout($session_id);
	echo "Logged out.\n";
} catch (SoapFault $e) {
	echo $client->__getLastResponse();
	die('SOAP Error: ' . $e->getMessage() . "\n");
}
