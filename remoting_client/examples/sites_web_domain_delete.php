<?php
/**
 * sites_web_domain_delete
 *
 * Deletes a website.
 *
 * Parameters:
 * - session_id: the session ID returned by login
 * - primary_id: the ID of the website
 *
 * Returns: the number of deleted records.
 *
 * Notes: Also deletes the subdomains, alias domains, FTP, shell and WebDAV users, cron jobs, backups, APS instances,
 * protected folders and traffic statistics of the website; its databases stay and are no longer linked to a website.
 */

require 'soap_config.php';

$client = new SoapClient(null, $soap_options);

try {
	$session_id = $client->login($username, $password);
	echo "Logged in. Session ID: $session_id\n";

	//* Set the function parameters.
	$primary_id = 1;

	$affected_rows = $client->sites_web_domain_delete($session_id, $primary_id);
	echo "Deleted records: $affected_rows\n";

	$client->logout($session_id);
	echo "Logged out.\n";
} catch (SoapFault $e) {
	echo $client->__getLastResponse();
	die('SOAP Error: ' . $e->getMessage() . "\n");
}
