<?php
/**
 * mail_domain_set_status
 *
 * Activates or deactivates a mail domain.
 *
 * Parameters:
 * - session_id: the session ID returned by login
 * - primary_id: the ID of the mail domain
 * - status: 'active' or 'inactive'
 *
 * Returns: the number of changed records: 1 when the status changed, 0 when the domain had this status already or
 * does not exist.
 *
 * Notes: The same as mail_domain_update with active y or n.
 */

require 'soap_config.php';

$client = new SoapClient(null, $soap_options);

try {
	$session_id = $client->login($username, $password);
	echo "Logged in. Session ID: $session_id\n";

	//* Set the function parameters.
	$primary_id = 1;
	$status = 'inactive'; // 'active' or 'inactive'

	$affected_rows = $client->mail_domain_set_status($session_id, $primary_id, $status);
	echo "Changed records: $affected_rows\n";

	$client->logout($session_id);
	echo "Logged out.\n";
} catch (SoapFault $e) {
	echo $client->__getLastResponse();
	die('SOAP Error: ' . $e->getMessage() . "\n");
}
