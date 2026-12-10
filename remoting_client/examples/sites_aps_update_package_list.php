<?php
/**
 * sites_aps_update_package_list
 *
 * Downloads the current package list of the APS catalog and updates the packages in the panel.
 *
 * Parameters:
 * - session_id: the session ID returned by login
 *
 * Returns: true.
 *
 * Notes: the call can take several minutes; the panel server must be able to reach the APS catalog.
 */

require 'soap_config.php';

$client = new SoapClient(null, $soap_options);

try {
	$session_id = $client->login($username, $password);
	echo "Logged in. Session ID: $session_id\n";

	$result = $client->sites_aps_update_package_list($session_id);
	echo 'Result: ' . var_export($result, true) . "\n";

	$client->logout($session_id);
	echo "Logged out.\n";
} catch (SoapFault $e) {
	echo $client->__getLastResponse();
	die('SOAP Error: ' . $e->getMessage() . "\n");
}
