<?php
/**
 * dns_rr_get_all_by_zone
 *
 * Returns all records of a primary DNS zone.
 *
 * Parameters:
 * - session_id: the session ID returned by login
 * - zone_id: the ID of the zone
 *
 * Returns: an array of the records of all types.
 *
 * Notes: Needs the remote function dns_zone_get.
 */

require 'soap_config.php';

$client = new SoapClient(null, $soap_options);

try {
	$session_id = $client->login($username, $password);
	echo "Logged in. Session ID: $session_id\n";

	//* Set the function parameters.
	$zone_id = 1;

	$records = $client->dns_rr_get_all_by_zone($session_id, $zone_id);
	print_r($records);

	$client->logout($session_id);
	echo "Logged out.\n";
} catch (SoapFault $e) {
	echo $client->__getLastResponse();
	die('SOAP Error: ' . $e->getMessage() . "\n");
}
