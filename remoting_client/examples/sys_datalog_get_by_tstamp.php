<?php
/**
 * sys_datalog_get_by_tstamp
 *
 * Reads the datalog entries (changes that the servers apply) since a point in time.
 *
 * Parameters:
 * - session_id: the session ID returned by login
 * - tstamp: Unix timestamp; entries from this time on are returned
 *
 * Returns: an array of datalog entries (newest first), see sys_datalog_get; nothing (null) for a timestamp of 0
 * or less.
 *
 * Notes: Needs the remote permission "Datalog functions".
 */

require 'soap_config.php';

$client = new SoapClient(null, $soap_options);

try {
	$session_id = $client->login($username, $password);
	echo "Logged in. Session ID: $session_id\n";

	//* Set the function parameters.
	$tstamp = time() - 3600; // the changes of the last hour

	$datalog = $client->sys_datalog_get_by_tstamp($session_id, $tstamp);
	print_r($datalog);

	$client->logout($session_id);
	echo "Logged out.\n";
} catch (SoapFault $e) {
	echo $client->__getLastResponse();
	die('SOAP Error: ' . $e->getMessage() . "\n");
}
