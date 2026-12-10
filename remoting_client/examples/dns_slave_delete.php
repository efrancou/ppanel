<?php
/**
 * dns_slave_delete
 *
 * Deletes a secondary DNS zone.
 *
 * Parameters:
 * - session_id: the session ID returned by login
 * - primary_id: the ID of the secondary zone
 *
 * Returns: the number of deleted zones (0 or 1).
 *
 * Notes: Needs the remote function dns_zone_delete.
 */

require 'soap_config.php';

$client = new SoapClient(null, $soap_options);

try {
	$session_id = $client->login($username, $password);
	echo "Logged in. Session ID: $session_id\n";

	//* Set the function parameters.
	$primary_id = 1;

	$affected_rows = $client->dns_slave_delete($session_id, $primary_id);
	echo "Deleted zones: $affected_rows\n";

	$client->logout($session_id);
	echo "Logged out.\n";
} catch (SoapFault $e) {
	echo $client->__getLastResponse();
	die('SOAP Error: ' . $e->getMessage() . "\n");
}
