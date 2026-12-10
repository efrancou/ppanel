<?php
/**
 * mail_catchall_add
 *
 * Adds a catchall: the mail to all addresses of a domain that have no mailbox, alias or forward goes to one
 * address.
 *
 * Parameters:
 * - session_id: the session ID returned by login
 * - client_id: the ID of a client (0: the admin); the record gets the owner of its mail domain
 * - params: the fields of the catchall (see the example; fields that are not sent get the default of the panel
 *   form)
 *
 * Returns: the ID of the new catchall.
 */

require 'soap_config.php';

$client = new SoapClient(null, $soap_options);

try {
	$session_id = $client->login($username, $password);
	echo "Logged in. Session ID: $session_id\n";

	//* Set the function parameters.
	$client_id = 1;
	$params = array(
		'server_id' => 1, // the server of the mail domain
		'source' => '@example.com', // '@' and the mail domain
		'destination' => 'info@example.com', // one address
		'type' => 'catchall', // always 'catchall'
		'allow_send_as' => 'n',
		'greylisting' => 'n',
		'active' => 'y'
	);

	$forwarding_id = $client->mail_catchall_add($session_id, $client_id, $params);
	echo "Catchall ID: $forwarding_id\n";

	$client->logout($session_id);
	echo "Logged out.\n";
} catch (SoapFault $e) {
	echo $client->__getLastResponse();
	die('SOAP Error: ' . $e->getMessage() . "\n");
}
