<?php
/**
 * sites_ftp_user_get
 *
 * Returns an FTP user.
 *
 * Parameters:
 * - session_id: the session ID returned by login
 * - primary_id: the ID of the FTP user
 *
 * Returns: the FTP user record as an array (without the password).
 *
 * Notes: -1 as primary_id returns all records, an array of field => value (for example
 *   array('parent_domain_id' => 1)) returns the matching records ('%' in a value matches like SQL LIKE).
 */

require 'soap_config.php';

$client = new SoapClient(null, $soap_options);

try {
	$session_id = $client->login($username, $password);
	echo "Logged in. Session ID: $session_id\n";

	//* Set the function parameters.
	$primary_id = 1;

	$ftp_user = $client->sites_ftp_user_get($session_id, $primary_id);
	print_r($ftp_user);

	$client->logout($session_id);
	echo "Logged out.\n";
} catch (SoapFault $e) {
	echo $client->__getLastResponse();
	die('SOAP Error: ' . $e->getMessage() . "\n");
}
