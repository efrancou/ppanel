<?php
/**
 * sites_aps_available_packages_list
 *
 * Returns the APS packages that can be installed.
 *
 * Parameters:
 * - session_id: the session ID returned by login
 * - params: 'all_packages' => true also returns the locked packages (optional, default: only the enabled packages)
 *
 * Returns: an array of package records (id, name, version, release, category, package_status, ...).
 */

require 'soap_config.php';

$client = new SoapClient(null, $soap_options);

try {
	$session_id = $client->login($username, $password);
	echo "Logged in. Session ID: $session_id\n";

	//* Set the function parameters.
	$params = array(
		'all_packages' => false
	);

	$packages = $client->sites_aps_available_packages_list($session_id, $params);
	print_r($packages);

	$client->logout($session_id);
	echo "Logged out.\n";
} catch (SoapFault $e) {
	echo $client->__getLastResponse();
	die('SOAP Error: ' . $e->getMessage() . "\n");
}
