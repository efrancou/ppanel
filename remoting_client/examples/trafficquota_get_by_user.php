<?php
/**
 * trafficquota_get_by_user
 *
 * Returns the web traffic of the active websites, subdomains and alias domains of a client.
 *
 * Parameters:
 * - session_id: the session ID returned by login
 * - client_id: the ID of the client (0: all websites)
 * - lastdays: also return the traffic of the last days (optional, default 0: no)
 *
 * Returns: an array with the domain as key and domain_id, this_month, this_year, last_month, last_year (and lastdays
 * when requested) in bytes.
 */

require 'soap_config.php';

$client = new SoapClient(null, $soap_options);

try {
	$session_id = $client->login($username, $password);
	echo "Logged in. Session ID: $session_id\n";

	//* Set the function parameters.
	$client_id = 1;
	$lastdays = 7;

	$traffic = $client->trafficquota_get_by_user($session_id, $client_id, $lastdays);
	print_r($traffic);

	$client->logout($session_id);
	echo "Logged out.\n";
} catch (SoapFault $e) {
	echo $client->__getLastResponse();
	die('SOAP Error: ' . $e->getMessage() . "\n");
}
