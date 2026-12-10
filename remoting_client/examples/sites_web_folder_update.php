<?php
/**
 * sites_web_folder_update
 *
 * Changes a protected folder of a website.
 *
 * Parameters:
 * - session_id: the session ID returned by login
 * - client_id: the ID of the client that owns the record (0: keeps the owner; another client moves the record to
 *   that client)
 * - primary_id: the ID of the folder
 * - params: the fields to change (fields that are not sent keep their value), see sites_web_folder_add
 *
 * Returns: the number of changed records (0 when nothing changed).
 */

require 'soap_config.php';

$client = new SoapClient(null, $soap_options);

try {
	$session_id = $client->login($username, $password);
	echo "Logged in. Session ID: $session_id\n";

	//* Set the function parameters.
	$client_id = 1;
	$primary_id = 1;
	$params = array(
		'active' => 'n'
	);

	$affected_rows = $client->sites_web_folder_update($session_id, $client_id, $primary_id, $params);
	echo "Changed records: $affected_rows\n";

	$client->logout($session_id);
	echo "Logged out.\n";
} catch (SoapFault $e) {
	echo $client->__getLastResponse();
	die('SOAP Error: ' . $e->getMessage() . "\n");
}
