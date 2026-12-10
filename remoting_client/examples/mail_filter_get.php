<?php
/**
 * mail_filter_get
 *
 * Returns a Postfix content filter.
 *
 * Parameters:
 * - session_id: the session ID returned by login
 * - primary_id: the ID of the filter; -1 returns all content filters, an array of field => value returns the
 *   matching records (% as wildcard, #OFFSET# and #LIMIT# for paging)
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

	$content_filter = $client->mail_filter_get($session_id, $primary_id);
	print_r($content_filter);

	$client->logout($session_id);
	echo "Logged out.\n";
} catch (SoapFault $e) {
	echo $client->__getLastResponse();
	die('SOAP Error: ' . $e->getMessage() . "\n");
}
