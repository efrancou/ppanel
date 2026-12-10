<?php
/**
 * config_value_delete
 *
 * Deletes an entry of the key/value store of ISPConfig (table sys_config).
 *
 * Parameters:
 * - session_id: the session ID returned by login
 * - group: the group of the entry
 * - name: the name of the entry within the group
 *
 * Returns: true.
 *
 * Notes: Fails with record_nonexist_error when there is no such entry.
 */

require 'soap_config.php';

$client = new SoapClient(null, $soap_options);

try {
	$session_id = $client->login($username, $password);
	echo "Logged in. Session ID: $session_id\n";

	//* Set the function parameters.
	$group = 'example';
	$name = 'last_sync';

	$deleted = $client->config_value_delete($session_id, $group, $name);
	echo 'Deleted: ' . ($deleted ? 'yes' : 'no') . "\n";

	$client->logout($session_id);
	echo "Logged out.\n";
} catch (SoapFault $e) {
	echo $client->__getLastResponse();
	die('SOAP Error: ' . $e->getMessage() . "\n");
}
