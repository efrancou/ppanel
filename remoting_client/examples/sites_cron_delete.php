<?php
/**
 * sites_cron_delete
 *
 * Deletes a cron job.
 *
 * Parameters:
 * - session_id: the session ID returned by login
 * - cron_id: the ID of the cron job
 *
 * Returns: the number of deleted records.
 */

require 'soap_config.php';

$client = new SoapClient(null, $soap_options);

try {
	$session_id = $client->login($username, $password);
	echo "Logged in. Session ID: $session_id\n";

	//* Set the function parameters.
	$cron_id = 1;

	$affected_rows = $client->sites_cron_delete($session_id, $cron_id);
	echo "Deleted records: $affected_rows\n";

	$client->logout($session_id);
	echo "Logged out.\n";
} catch (SoapFault $e) {
	echo $client->__getLastResponse();
	die('SOAP Error: ' . $e->getMessage() . "\n");
}
