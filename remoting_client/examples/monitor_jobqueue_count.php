<?php
/**
 * monitor_jobqueue_count
 *
 * Counts the pending changes (datalog entries) that a server has not processed yet.
 *
 * Parameters:
 * - session_id: the session ID returned by login
 * - server_id: the ID of the server (optional, default 0: all servers)
 *
 * Returns: the number of pending changes.
 *
 * Notes: Needs the remote permission "Monitor functions". A mirror server also counts the pending changes of
 * its master server.
 */

require 'soap_config.php';

$client = new SoapClient(null, $soap_options);

try {
	$session_id = $client->login($username, $password);
	echo "Logged in. Session ID: $session_id\n";

	//* Set the function parameters.
	$server_id = 1;

	$jobqueue_count = $client->monitor_jobqueue_count($session_id, $server_id);
	echo "Pending changes: $jobqueue_count\n";

	$client->logout($session_id);
	echo "Logged out.\n";
} catch (SoapFault $e) {
	echo $client->__getLastResponse();
	die('SOAP Error: ' . $e->getMessage() . "\n");
}
