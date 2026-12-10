<?php
/**
 * sites_web_vhost_aliasdomain_delete
 *
 * Deletes an alias domain with its own folder in a website.
 *
 * Parameters:
 * - session_id: the session ID returned by login
 * - primary_id: the ID of the alias domain
 *
 * Returns: the number of deleted records.
 *
 * Notes: Also deletes the protected folders of the alias domain. Needs the remote permission of
 * sites_web_aliasdomain_delete.
 */

require 'soap_config.php';

$client = new SoapClient(null, $soap_options);

try {
	$session_id = $client->login($username, $password);
	echo "Logged in. Session ID: $session_id\n";

	//* Set the function parameters.
	$primary_id = 1;

	$affected_rows = $client->sites_web_vhost_aliasdomain_delete($session_id, $primary_id);
	echo "Deleted records: $affected_rows\n";

	$client->logout($session_id);
	echo "Logged out.\n";
} catch (SoapFault $e) {
	echo $client->__getLastResponse();
	die('SOAP Error: ' . $e->getMessage() . "\n");
}
