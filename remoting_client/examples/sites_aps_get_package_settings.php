<?php
/**
 * sites_aps_get_package_settings
 *
 * Returns the settings an installation of an APS package asks for.
 *
 * Parameters:
 * - session_id: the session ID returned by login
 * - primary_id: the ID of the package
 *
 * Returns: an array of settings, each with SettingID (the parameter name for sites_aps_install_package),
 *   SettingName, SettingType, SettingDefaultValue, SettingChoices (enum settings), ...
 *
 * Notes: needs the remote permission of sites_aps_get_package_details.
 */

require 'soap_config.php';

$client = new SoapClient(null, $soap_options);

try {
	$session_id = $client->login($username, $password);
	echo "Logged in. Session ID: $session_id\n";

	//* Set the function parameters.
	$primary_id = 1;

	$package_settings = $client->sites_aps_get_package_settings($session_id, $primary_id);
	print_r($package_settings);

	$client->logout($session_id);
	echo "Logged out.\n";
} catch (SoapFault $e) {
	echo $client->__getLastResponse();
	die('SOAP Error: ' . $e->getMessage() . "\n");
}
