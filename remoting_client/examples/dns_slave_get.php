<?php
/**
 * dns_slave_get
 *
 * Returns a secondary DNS zone.
 *
 * Parameters:
 * - session_id: the session ID returned by login
 * - primary_id: the ID of the secondary zone; -1 returns all secondary zones, an array of field => value works as filter (e.g. array('origin' => 'example.net.'); % as wildcard)
 *
 * Returns: the zone as an array (an empty array when it does not exist), or an array of zones for -1 or a filter.
 *
 * Notes: Needs the remote function dns_zone_get.
 */

require 'soap_config.php';

$client = new SoapClient(null, $soap_options);

try {
	$session_id = $client->login($username, $password);
	echo "Logged in. Session ID: $session_id\n";

	//* Set the function parameters.
	$primary_id = 1;

	$zone = $client->dns_slave_get($session_id, $primary_id);
	print_r($zone);

	$client->logout($session_id);
	echo "Logged out.\n";
} catch (SoapFault $e) {
	echo $client->__getLastResponse();
	die('SOAP Error: ' . $e->getMessage() . "\n");
}
