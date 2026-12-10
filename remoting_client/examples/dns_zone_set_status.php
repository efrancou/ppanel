<?php
/**
 * dns_zone_set_status
 *
 * Enables or disables a primary DNS zone.
 *
 * Parameters:
 * - session_id: the session ID returned by login
 * - primary_id: the ID of the zone
 * - status: 'active' or 'inactive'
 *
 * Returns: 1 when the status changed, 0 otherwise.
 *
 * Notes: Other status values are refused with status_undefined.
 */

require 'soap_config.php';

$client = new SoapClient(null, $soap_options);

try {
	$session_id = $client->login($username, $password);
	echo "Logged in. Session ID: $session_id\n";

	//* Set the function parameters.
	$primary_id = 1;
	$status = 'inactive';

	$changed = $client->dns_zone_set_status($session_id, $primary_id, $status);
	echo "Changed: $changed\n";

	$client->logout($session_id);
	echo "Logged out.\n";
} catch (SoapFault $e) {
	echo $client->__getLastResponse();
	die('SOAP Error: ' . $e->getMessage() . "\n");
}
