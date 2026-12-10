<?php
/**
 * domains_domain_update
 *
 * Changes a domain of the domain module.
 *
 * Parameters:
 * - session_id: the session ID returned by login
 * - client_id: the ID of the client the domain is assigned to (0: the admin)
 * - primary_id: the ID of the domain
 * - params: the fields to change, see domains_domain_add (fields that are not sent keep their value)
 *
 * Returns: the number of changed records.
 *
 * Notes: A domain that is used by a website, mail domain, DNS zone or secondary zone can not be renamed
 * (domain_in_use).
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
		'domain' => 'store.example.com'
	);

	$affected_rows = $client->domains_domain_update($session_id, $client_id, $primary_id, $params);
	echo "Changed records: $affected_rows\n";

	$client->logout($session_id);
	echo "Logged out.\n";
} catch (SoapFault $e) {
	echo $client->__getLastResponse();
	die('SOAP Error: ' . $e->getMessage() . "\n");
}
