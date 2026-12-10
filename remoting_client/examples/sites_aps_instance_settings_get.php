<?php
/**
 * sites_aps_instance_settings_get
 *
 * Returns the settings an APS instance was installed with.
 *
 * Parameters:
 * - session_id: the session ID returned by login
 * - primary_id: the ID of the APS instance
 *
 * Returns: an array of setting records (name, value), for example main_domain and main_location.
 *
 * Notes: needs the remote permission of sites_aps_instance_get.
 */

require 'soap_config.php';

$client = new SoapClient(null, $soap_options);

try {
	$session_id = $client->login($username, $password);
	echo "Logged in. Session ID: $session_id\n";

	//* Set the function parameters.
	$primary_id = 1;

	$instance_settings = $client->sites_aps_instance_settings_get($session_id, $primary_id);
	print_r($instance_settings);

	$client->logout($session_id);
	echo "Logged out.\n";
} catch (SoapFault $e) {
	echo $client->__getLastResponse();
	die('SOAP Error: ' . $e->getMessage() . "\n");
}
