<?php
/**
 * sites_aps_change_package_status
 *
 * Enables or locks an APS package.
 *
 * Parameters:
 * - session_id: the session ID returned by login
 * - primary_id: the ID of the package
 * - params: 'package_status' => 2 (enabled) or 1 (locked); clients can install enabled packages only
 *
 * Returns: true.
 */

require 'soap_config.php';

$client = new SoapClient(null, $soap_options);

try {
	$session_id = $client->login($username, $password);
	echo "Logged in. Session ID: $session_id\n";

	//* Set the function parameters.
	$primary_id = 1;
	$params = array(
		'package_status' => 2 // 2: enabled, 1: locked
	);

	$result = $client->sites_aps_change_package_status($session_id, $primary_id, $params);
	echo 'Result: ' . var_export($result, true) . "\n";

	$client->logout($session_id);
	echo "Logged out.\n";
} catch (SoapFault $e) {
	echo $client->__getLastResponse();
	die('SOAP Error: ' . $e->getMessage() . "\n");
}
