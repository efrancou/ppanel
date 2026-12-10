<?php
/**
 * client_template_additional_get
 *
 * Lists the additional client templates assigned to a client.
 *
 * Parameters:
 * - session_id: the session ID returned by login
 * - client_id: the ID of the client
 *
 * Returns: an array of assignments with assigned_template_id, client_id and client_template_id.
 *
 * Notes: Needs the remote permission "Client functions" (client_get).
 */

require 'soap_config.php';

$client = new SoapClient(null, $soap_options);

try {
	$session_id = $client->login($username, $password);
	echo "Logged in. Session ID: $session_id\n";

	//* Set the function parameters.
	$client_id = 1;

	$templates = $client->client_template_additional_get($session_id, $client_id);
	print_r($templates);

	$client->logout($session_id);
	echo "Logged out.\n";
} catch (SoapFault $e) {
	echo $client->__getLastResponse();
	die('SOAP Error: ' . $e->getMessage() . "\n");
}
