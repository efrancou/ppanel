<?php
/**
 * server_get
 *
 * Reads the configuration of a server (System > Server Config).
 *
 * Parameters:
 * - session_id: the session ID returned by login
 * - server_id: the ID of the server (optional; empty or 0: all servers)
 * - section: the section of the configuration, e.g. 'server', 'mail', 'web', 'dns' (optional, default '': all
 *   sections)
 *
 * Returns: the settings as array key => value (with all sections: section => settings); for all servers an
 * array server ID => configuration.
 *
 * Notes: Needs the remote permission "Server functions".
 */

require 'soap_config.php';

$client = new SoapClient(null, $soap_options);

try {
	$session_id = $client->login($username, $password);
	echo "Logged in. Session ID: $session_id\n";

	//* Set the function parameters.
	$server_id = 1;
	$section = 'server';

	$server_config = $client->server_get($session_id, $server_id, $section);
	print_r($server_config);

	$client->logout($session_id);
	echo "Logged out.\n";
} catch (SoapFault $e) {
	echo $client->__getLastResponse();
	die('SOAP Error: ' . $e->getMessage() . "\n");
}
