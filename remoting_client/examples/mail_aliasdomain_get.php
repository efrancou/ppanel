<?php
/**
 * mail_aliasdomain_get
 *
 * Returns an alias domain.
 *
 * Parameters:
 * - session_id: the session ID returned by login
 * - primary_id: the ID of the alias domain; -1 returns all records of the mail forwarding table (aliases, forwards,
 *   catchalls and alias domains), an array of field => value returns the matching records (% as wildcard, #OFFSET#
 *   and #LIMIT# for paging), e.g. array('type' => 'aliasdomain')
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

	$alias_domain = $client->mail_aliasdomain_get($session_id, $primary_id);
	print_r($alias_domain);

	$client->logout($session_id);
	echo "Logged out.\n";
} catch (SoapFault $e) {
	echo $client->__getLastResponse();
	die('SOAP Error: ' . $e->getMessage() . "\n");
}
