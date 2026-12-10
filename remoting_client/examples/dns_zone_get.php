<?php
/**
 * dns_zone_get
 *
 * Returns a primary DNS zone (the SOA record).
 *
 * Parameters:
 * - session_id: the session ID returned by login
 * - primary_id: the ID of the zone; -1 returns all zones, an array of field => value works as filter (e.g. array('origin' => 'example.com.'); % as wildcard)
 *
 * Returns: the zone as an array (an empty array when it does not exist), or an array of zones for -1 or a filter.
 *
 * Notes: dns_zone_get_id returns the ID of a zone name.
 */

require 'soap_config.php';

$client = new SoapClient(null, $soap_options);

try {
	$session_id = $client->login($username, $password);
	echo "Logged in. Session ID: $session_id\n";

	//* Set the function parameters.
	$primary_id = 1;

	$zone = $client->dns_zone_get($session_id, $primary_id);
	print_r($zone);

	$client->logout($session_id);
	echo "Logged out.\n";
} catch (SoapFault $e) {
	echo $client->__getLastResponse();
	die('SOAP Error: ' . $e->getMessage() . "\n");
}
