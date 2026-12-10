<?php
/**
 * dns_ds_update
 *
 * Changes a DS record (the DNSSEC key of a delegated subzone; the name needs NS records).
 *
 * Parameters:
 * - session_id: the session ID returned by login
 * - client_id: not used, the record keeps the owner of its zone
 * - primary_id: the ID of the DS record
 * - params: the fields that change (fields that are not sent keep their value)
 * - update_serial: true increases the serial of the zone (optional, default false)
 *
 * Returns: the number of changed records (0 or 1).
 *
 * Notes: The ID of a record of another type is refused with invalid_id.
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
		'ttl' => 7200
	);
	$update_serial = true;

	$affected_rows = $client->dns_ds_update($session_id, $client_id, $primary_id, $params, $update_serial);
	echo "Changed records: $affected_rows\n";

	$client->logout($session_id);
	echo "Logged out.\n";
} catch (SoapFault $e) {
	echo $client->__getLastResponse();
	die('SOAP Error: ' . $e->getMessage() . "\n");
}
