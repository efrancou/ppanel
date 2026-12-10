<?php
/**
 * mail_whitelist_get
 *
 * Returns an entry of the Postfix whitelist.
 *
 * Parameters:
 * - session_id: the session ID returned by login
 * - primary_id: the ID of the entry; -1 returns all entries of the Postfix access table (white- and blacklist), an
 *   array of field => value returns the matching records (% as wildcard, #OFFSET# and #LIMIT# for paging), e.g.
 *   array('access' => 'OK')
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

	$whitelist_entry = $client->mail_whitelist_get($session_id, $primary_id);
	print_r($whitelist_entry);

	$client->logout($session_id);
	echo "Logged out.\n";
} catch (SoapFault $e) {
	echo $client->__getLastResponse();
	die('SOAP Error: ' . $e->getMessage() . "\n");
}
