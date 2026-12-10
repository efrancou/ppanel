<?php
/**
 * sites_web_folder_user_update
 *
 * Changes a user of a protected folder.
 *
 * Parameters:
 * - session_id: the session ID returned by login
 * - client_id: the ID of the client that owns the record (0: keeps the owner; another client moves the record to
 *   that client)
 * - primary_id: the ID of the folder user
 * - params: the fields to change (fields that are not sent keep their value, an empty password keeps the password),
 *   see sites_web_folder_user_add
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
		'password' => 'Example-Pass-456'
	);

	$affected_rows = $client->sites_web_folder_user_update($session_id, $client_id, $primary_id, $params);
	echo "Changed records: $affected_rows\n";

	$client->logout($session_id);
	echo "Logged out.\n";
} catch (SoapFault $e) {
	echo $client->__getLastResponse();
	die('SOAP Error: ' . $e->getMessage() . "\n");
}
