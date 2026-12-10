<?php
/**
 * client_templates_get_all
 *
 * Lists all client templates (master and additional templates).
 *
 * Parameters:
 * - session_id: the session ID returned by login
 *
 * Returns: an array of template records; template_type is 'm' for master and 'a' for additional templates.
 *
 * Notes: Needs the remote permission "Server functions".
 */

require 'soap_config.php';

$client = new SoapClient(null, $soap_options);

try {
	$session_id = $client->login($username, $password);
	echo "Logged in. Session ID: $session_id\n";

	$templates = $client->client_templates_get_all($session_id);
	print_r($templates);

	$client->logout($session_id);
	echo "Logged out.\n";
} catch (SoapFault $e) {
	echo $client->__getLastResponse();
	die('SOAP Error: ' . $e->getMessage() . "\n");
}
