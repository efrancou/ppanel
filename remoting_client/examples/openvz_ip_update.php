<?php
/**
 * openvz_ip_update
 *
 * Changes an IP address for virtual servers.
 *
 * Parameters:
 * - session_id: the session ID returned by login
 * - client_id: the ID of the client the record belongs to (0: the admin)
 * - ip_id: the ID of the IP address
 * - params: the fields to change, see openvz_ip_add (fields that are not sent keep their value)
 *
 * Returns: the number of changed records.
 *
 * Notes: Needs the remote permission "OpenVZ VM functions".
 */

require 'soap_config.php';

$client = new SoapClient(null, $soap_options);

try {
	$session_id = $client->login($username, $password);
	echo "Logged in. Session ID: $session_id\n";

	//* Set the function parameters.
	$client_id = 0;
	$ip_id = 1;
	$params = array(
		'reserved' => 'y'
	);

	$affected_rows = $client->openvz_ip_update($session_id, $client_id, $ip_id, $params);
	echo "Changed records: $affected_rows\n";

	$client->logout($session_id);
	echo "Logged out.\n";
} catch (SoapFault $e) {
	echo $client->__getLastResponse();
	die('SOAP Error: ' . $e->getMessage() . "\n");
}
