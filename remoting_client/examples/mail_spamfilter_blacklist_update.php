<?php
/**
 * mail_spamfilter_blacklist_update
 *
 * Changes a spamfilter blacklist entry.
 *
 * Parameters:
 * - session_id: the session ID returned by login
 * - client_id: the ID of the client that becomes the owner of the record (0: the owner stays)
 * - primary_id: the ID of the entry
 * - params: the fields to change (fields that are not sent keep their value)
 *
 * Returns: the number of changed records (0 when nothing changed).
 *
 * Notes: An entry of the whitelist is refused (invalid_id).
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
		'priority' => 7 // 1 (lowest) to 10 (highest)
	);

	$affected_rows = $client->mail_spamfilter_blacklist_update($session_id, $client_id, $primary_id, $params);
	echo "Changed records: $affected_rows\n";

	$client->logout($session_id);
	echo "Logged out.\n";
} catch (SoapFault $e) {
	echo $client->__getLastResponse();
	die('SOAP Error: ' . $e->getMessage() . "\n");
}
