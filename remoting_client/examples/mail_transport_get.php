<?php
/**
 * mail_transport_get
 *
 * Returns a mail transport.
 *
 * Parameters:
 * - session_id: the session ID returned by login
 * - primary_id: the ID of the transport; -1 returns all transports, an array of field => value returns the matching
 *   records (% as wildcard, #OFFSET# and #LIMIT# for paging)
 *
 * Returns: the record as an array (field => value); with -1 or a filter array, an array of records.
 */

require 'soap_config.php';

$client = new SoapClient(null, $soap_options);

try {
	$session_id = $client->login($username, $password);
	echo "Logged in. Session ID: $session_id\n";

	//* Set the function parameters.
	$primary_id = 1;

	$transport = $client->mail_transport_get($session_id, $primary_id);
	print_r($transport);

	$client->logout($session_id);
	echo "Logged out.\n";
} catch (SoapFault $e) {
	echo $client->__getLastResponse();
	die('SOAP Error: ' . $e->getMessage() . "\n");
}
