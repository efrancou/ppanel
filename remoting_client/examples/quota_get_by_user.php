<?php
/**
 * quota_get_by_user
 *
 * Returns the websites of a client with their disk usage and quota.
 *
 * Parameters:
 * - session_id: the session ID returned by login
 * - client_id: the ID of the client (a reseller also gets the websites of its clients)
 *
 * Returns: an array of website records, each with used, soft, hard and files (KB and number of files as the server
 * reported them), used_raw, soft_raw and hard_raw (bytes, -1: unlimited), files_raw and used_percentage.
 *
 * Notes: The values come from the quota monitor of the server; without quota data they are empty.
 */

require 'soap_config.php';

$client = new SoapClient(null, $soap_options);

try {
	$session_id = $client->login($username, $password);
	echo "Logged in. Session ID: $session_id\n";

	//* Set the function parameters.
	$client_id = 1;

	$quota = $client->quota_get_by_user($session_id, $client_id);
	print_r($quota);

	$client->logout($session_id);
	echo "Logged out.\n";
} catch (SoapFault $e) {
	echo $client->__getLastResponse();
	die('SOAP Error: ' . $e->getMessage() . "\n");
}
