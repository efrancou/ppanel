<?php
/**
 * mail_user_get_all_by_client
 *
 * Returns the mailboxes of a client.
 *
 * Parameters:
 * - session_id: the session ID returned by login
 * - client_id: the ID of the client
 *
 * Returns: an array of mailbox records (empty when the client has no mailboxes).
 *
 * Notes: The password is not part of the result.
 */

require 'soap_config.php';

$client = new SoapClient(null, $soap_options);

try {
	$session_id = $client->login($username, $password);
	echo "Logged in. Session ID: $session_id\n";

	//* Set the function parameters.
	$client_id = 1;

	$mailboxes = $client->mail_user_get_all_by_client($session_id, $client_id);
	print_r($mailboxes);

	$client->logout($session_id);
	echo "Logged out.\n";
} catch (SoapFault $e) {
	echo $client->__getLastResponse();
	die('SOAP Error: ' . $e->getMessage() . "\n");
}
