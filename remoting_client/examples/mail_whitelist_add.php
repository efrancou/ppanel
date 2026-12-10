<?php
/**
 * mail_whitelist_add
 *
 * Adds an entry to the Postfix whitelist (the access table of the mail server).
 *
 * Parameters:
 * - session_id: the session ID returned by login
 * - client_id: the ID of the client that owns the record (0: the admin)
 * - params: the fields of the entry (see the example; fields that are not sent get the default of the panel form)
 *
 * Returns: the ID of the new entry.
 */

require 'soap_config.php';

$client = new SoapClient(null, $soap_options);

try {
	$session_id = $client->login($username, $password);
	echo "Logged in. Session ID: $session_id\n";

	//* Set the function parameters.
	$client_id = 1;
	$params = array(
		'server_id' => 1, // a mail server that is not a mirror
		'source' => 'someone@example.net', // 'client': a host name or IP address, otherwise an address, 'user@', '@domain' or a domain
		'type' => 'sender', // 'recipient', 'sender' or 'client'
		'access' => 'OK', // 'OK', 'DUNNO' or another Postfix access action
		'active' => 'y'
	);

	$access_id = $client->mail_whitelist_add($session_id, $client_id, $params);
	echo "Whitelist entry ID: $access_id\n";

	$client->logout($session_id);
	echo "Logged out.\n";
} catch (SoapFault $e) {
	echo $client->__getLastResponse();
	die('SOAP Error: ' . $e->getMessage() . "\n");
}
