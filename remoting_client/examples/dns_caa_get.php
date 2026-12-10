<?php
/**
 * dns_caa_get
 *
 * Returns a CAA record (the certificate authorities that may issue certificates for the name).
 *
 * Parameters:
 * - session_id: the session ID returned by login
 * - primary_id: the ID of the CAA record; -1 returns all CAA records, an array of field => value works as filter (e.g. array('zone' => 1); % as wildcard)
 *
 * Returns: the record as an array (an empty array when it does not exist, null for a record of another type), or an array of records for -1 or a filter.
 */

require 'soap_config.php';

$client = new SoapClient(null, $soap_options);

try {
	$session_id = $client->login($username, $password);
	echo "Logged in. Session ID: $session_id\n";

	//* Set the function parameters.
	$primary_id = 1;

	$record = $client->dns_caa_get($session_id, $primary_id);
	print_r($record);

	$client->logout($session_id);
	echo "Logged out.\n";
} catch (SoapFault $e) {
	echo $client->__getLastResponse();
	die('SOAP Error: ' . $e->getMessage() . "\n");
}
