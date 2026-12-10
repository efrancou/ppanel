<?php
/**
 * openvz_ip_delete
 *
 * Deletes an IP address for virtual servers.
 *
 * Parameters:
 * - session_id: the session ID returned by login
 * - ip_id: the ID of the IP address
 *
 * Returns: the number of deleted records.
 *
 * Notes: Needs the remote permission "OpenVZ VM functions".
 */

require 'soap_config.php';

$client = new SoapClient(null, $soap_options);

try {
	$session_id = $client->login($username, $password);
	echo "Logged in. Session ID: $session_id\n";

	//* Set the function parameters.
	$ip_id = 1;

	$affected_rows = $client->openvz_ip_delete($session_id, $ip_id);
	echo "Deleted records: $affected_rows\n";

	$client->logout($session_id);
	echo "Logged out.\n";
} catch (SoapFault $e) {
	echo $client->__getLastResponse();
	die('SOAP Error: ' . $e->getMessage() . "\n");
}
