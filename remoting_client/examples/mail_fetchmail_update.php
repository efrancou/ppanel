<?php
/**
 * mail_fetchmail_update
 *
 * Changes a fetchmail account.
 *
 * Parameters:
 * - session_id: the session ID returned by login
 * - client_id: the ID of the client that becomes the owner of the record (0: the owner stays)
 * - primary_id: the ID of the fetchmail account
 * - params: the fields to change (fields that are not sent keep their value)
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
		'source_delete' => 'y' // 'y': delete the fetched mail on the source server
	);

	$affected_rows = $client->mail_fetchmail_update($session_id, $client_id, $primary_id, $params);
	echo "Changed records: $affected_rows\n";

	$client->logout($session_id);
	echo "Logged out.\n";
} catch (SoapFault $e) {
	echo $client->__getLastResponse();
	die('SOAP Error: ' . $e->getMessage() . "\n");
}
