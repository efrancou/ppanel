<?php
/**
 * sites_aps_instance_get
 *
 * Returns an installed APS package (APS instance).
 *
 * Parameters:
 * - session_id: the session ID returned by login
 * - primary_id: the ID of the APS instance
 *
 * Returns: the instance record as an array (server_id, customer_id, package_id, instance_status, ...);
 *   instance_status 0: pending, 1: installing, 2: error, 3: installed, 4: removing.
 */

require 'soap_config.php';

$client = new SoapClient(null, $soap_options);

try {
	$session_id = $client->login($username, $password);
	echo "Logged in. Session ID: $session_id\n";

	//* Set the function parameters.
	$primary_id = 1;

	$instance = $client->sites_aps_instance_get($session_id, $primary_id);
	print_r($instance);

	$client->logout($session_id);
	echo "Logged out.\n";
} catch (SoapFault $e) {
	echo $client->__getLastResponse();
	die('SOAP Error: ' . $e->getMessage() . "\n");
}
