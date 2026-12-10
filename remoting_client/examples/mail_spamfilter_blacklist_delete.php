<?php
/**
 * mail_spamfilter_blacklist_delete
 *
 * Deletes a spamfilter blacklist entry.
 *
 * Parameters:
 * - session_id: the session ID returned by login
 * - primary_id: the ID of the entry
 *
 * Returns: the number of deleted records.
 *
 * Notes: An entry of the whitelist is refused (invalid_id).
 */

require 'soap_config.php';

$client = new SoapClient(null, $soap_options);

try {
	$session_id = $client->login($username, $password);
	echo "Logged in. Session ID: $session_id\n";

	//* Set the function parameters.
	$primary_id = 1;

	$affected_rows = $client->mail_spamfilter_blacklist_delete($session_id, $primary_id);
	echo "Deleted records: $affected_rows\n";

	$client->logout($session_id);
	echo "Logged out.\n";
} catch (SoapFault $e) {
	echo $client->__getLastResponse();
	die('SOAP Error: ' . $e->getMessage() . "\n");
}
