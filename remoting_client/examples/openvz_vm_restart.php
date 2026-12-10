<?php
/**
 * openvz_vm_restart
 *
 * Restarts a virtual server. The action is queued and run by the server.
 *
 * Parameters:
 * - session_id: the session ID returned by login
 * - vm_id: the ID of the virtual server
 *
 * Returns: nothing.
 *
 * Notes: Needs the remote permission "OpenVZ VM functions". Fails with action_pending when the virtual server
 * does not exist, is not active or already has this action pending.
 */

require 'soap_config.php';

$client = new SoapClient(null, $soap_options);

try {
	$session_id = $client->login($username, $password);
	echo "Logged in. Session ID: $session_id\n";

	//* Set the function parameters.
	$vm_id = 1;

	$client->openvz_vm_restart($session_id, $vm_id);
	echo "The restart of the virtual server is queued.\n";

	$client->logout($session_id);
	echo "Logged out.\n";
} catch (SoapFault $e) {
	echo $client->__getLastResponse();
	die('SOAP Error: ' . $e->getMessage() . "\n");
}
