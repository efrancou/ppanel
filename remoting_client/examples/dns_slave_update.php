<?php
/**
 * dns_slave_update
 *
 * Changes a secondary DNS zone.
 *
 * Parameters:
 * - session_id: the session ID returned by login
 * - client_id: the ID of the client that owns the zone; another client moves the zone to that client (0: keep the owner)
 * - primary_id: the ID of the secondary zone
 * - params: the fields that change (fields that are not sent keep their value)
 *
 * Returns: the number of changed records (0 or 1).
 *
 * Notes: Needs the remote function dns_zone_update.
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
		'ns' => '192.0.2.54' // the IP address of the primary name server
	);

	$affected_rows = $client->dns_slave_update($session_id, $client_id, $primary_id, $params);
	echo "Changed records: $affected_rows\n";

	$client->logout($session_id);
	echo "Logged out.\n";
} catch (SoapFault $e) {
	echo $client->__getLastResponse();
	die('SOAP Error: ' . $e->getMessage() . "\n");
}
