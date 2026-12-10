<?php
/**
 * mail_relay_recipient_get
 *
 * Returns a relay recipient.
 *
 * Parameters:
 * - session_id: the session ID returned by login
 * - primary_id: the ID of the relay recipient; -1 returns all relay recipients, an array of field => value returns
 *   the matching records (% as wildcard, #OFFSET# and #LIMIT# for paging)
 *
 * Returns: the record as an array (field => value); with -1 or a filter array, an array of records.
 *
 * Notes: Needs the remote permission "Mail relay functions".
 */

require 'soap_config.php';

$client = new SoapClient(null, $soap_options);

try {
	$session_id = $client->login($username, $password);
	echo "Logged in. Session ID: $session_id\n";

	//* Set the function parameters.
	$primary_id = 1;

	$relay_recipient = $client->mail_relay_recipient_get($session_id, $primary_id);
	print_r($relay_recipient);

	$client->logout($session_id);
	echo "Logged out.\n";
} catch (SoapFault $e) {
	echo $client->__getLastResponse();
	die('SOAP Error: ' . $e->getMessage() . "\n");
}
