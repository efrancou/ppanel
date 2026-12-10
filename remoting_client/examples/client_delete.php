<?php
/**
 * client_delete
 *
 * Deletes a client record together with its panel login and its group.
 *
 * Parameters:
 * - session_id: the session ID returned by login
 * - client_id: the ID of the client
 *
 * Returns: the number of deleted records.
 *
 * Notes: The websites, mail domains, DNS zones and other records of the client are not deleted, use
 * client_delete_everything for that.
 */

require 'soap_config.php';

$client = new SoapClient(null, $soap_options);

try {
	$session_id = $client->login($username, $password);
	echo "Logged in. Session ID: $session_id\n";

	//* Set the function parameters.
	$client_id = 1;

	$affected_rows = $client->client_delete($session_id, $client_id);
	echo "Deleted records: $affected_rows\n";

	$client->logout($session_id);
	echo "Logged out.\n";
} catch (SoapFault $e) {
	echo $client->__getLastResponse();
	die('SOAP Error: ' . $e->getMessage() . "\n");
}
