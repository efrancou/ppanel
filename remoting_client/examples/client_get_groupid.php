<?php
/**
 * client_get_groupid
 *
 * Reads the ID of the group of a client. The records of the client (websites, mail domains, ...) have this ID
 * as sys_groupid.
 *
 * Parameters:
 * - session_id: the session ID returned by login
 * - client_id: the ID of the client
 *
 * Returns: the group ID.
 *
 * Notes: Needs the remote permission "Client functions" (client_get_id). Fails with no_group_found when the
 * client has no group.
 */

require 'soap_config.php';

$client = new SoapClient(null, $soap_options);

try {
	$session_id = $client->login($username, $password);
	echo "Logged in. Session ID: $session_id\n";

	//* Set the function parameters.
	$client_id = 1;

	$group_id = $client->client_get_groupid($session_id, $client_id);
	echo "Group ID: $group_id\n";

	$client->logout($session_id);
	echo "Logged out.\n";
} catch (SoapFault $e) {
	echo $client->__getLastResponse();
	die('SOAP Error: ' . $e->getMessage() . "\n");
}
