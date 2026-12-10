<?php
/**
 * domains_get_all_by_user
 *
 * Lists the domains of the domain module that belong to a group.
 *
 * Parameters:
 * - session_id: the session ID returned by login
 * - group_id: the ID of the group of the client (see client_get_groupid)
 *
 * Returns: an array of domains with domain_id and domain.
 */

require 'soap_config.php';

$client = new SoapClient(null, $soap_options);

try {
	$session_id = $client->login($username, $password);
	echo "Logged in. Session ID: $session_id\n";

	//* Set the function parameters.
	$group_id = 1;

	$domains = $client->domains_get_all_by_user($session_id, $group_id);
	print_r($domains);

	$client->logout($session_id);
	echo "Logged out.\n";
} catch (SoapFault $e) {
	echo $client->__getLastResponse();
	die('SOAP Error: ' . $e->getMessage() . "\n");
}
