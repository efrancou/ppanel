<?php
/**
 * dns_alias_delete
 *
 * Deletes an ALIAS record (another name for a host name; written as CNAME into BIND zone files, so not at the zone name).
 *
 * Parameters:
 * - session_id: the session ID returned by login
 * - primary_id: the ID of the ALIAS record
 * - update_serial: true increases the serial of the zone (optional, default false)
 *
 * Returns: the number of deleted records (0 or 1).
 *
 * Notes: The ID of a record of another type is refused with invalid_id.
 */

require 'soap_config.php';

$client = new SoapClient(null, $soap_options);

try {
	$session_id = $client->login($username, $password);
	echo "Logged in. Session ID: $session_id\n";

	//* Set the function parameters.
	$primary_id = 1;
	$update_serial = true;

	$affected_rows = $client->dns_alias_delete($session_id, $primary_id, $update_serial);
	echo "Deleted records: $affected_rows\n";

	$client->logout($session_id);
	echo "Logged out.\n";
} catch (SoapFault $e) {
	echo $client->__getLastResponse();
	die('SOAP Error: ' . $e->getMessage() . "\n");
}
