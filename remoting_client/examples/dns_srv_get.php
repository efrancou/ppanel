<?php
/**
 * dns_srv_get
 *
 * Returns an SRV record (the host and port of a service).
 *
 * Parameters:
 * - session_id: the session ID returned by login
 * - primary_id: the ID of the SRV record; -1 returns all SRV records, an array of field => value works as filter (e.g. array('zone' => 1); % as wildcard)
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

	$record = $client->dns_srv_get($session_id, $primary_id);
	print_r($record);

	$client->logout($session_id);
	echo "Logged out.\n";
} catch (SoapFault $e) {
	echo $client->__getLastResponse();
	die('SOAP Error: ' . $e->getMessage() . "\n");
}
