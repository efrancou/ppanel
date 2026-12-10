<?php
/**
 * mail_domain_update
 *
 * Changes a mail domain.
 *
 * Parameters:
 * - session_id: the session ID returned by login
 * - client_id: the ID of the client that becomes the owner of the record (0: the owner stays)
 * - primary_id: the ID of the mail domain
 * - params: the fields to change (fields that are not sent keep their value)
 *
 * Returns: the number of changed records (0 when nothing changed).
 *
 * Notes: A new domain name is applied to the mailboxes, aliases, mailing lists, fetchmail accounts and spamfilter
 * users of the domain on its server.
 */

require 'soap_config.php';

$client = new SoapClient(null, $soap_options);

try {
	$session_id = $client->login($username, $password);
	echo "Logged in. Session ID: $session_id\n";

	//* Set the function parameters.
	$client_id = 1;
	$primary_id = 1;
	$params = array(
		'relay_host' => '[mail.example.net]:587', // empty or next hops: host, [host] or [IPv6 address], each with an optional :port, separated by commas
		'relay_user' => 'example',
		'relay_pass' => 'Example-Pass-123'
	);

	$affected_rows = $client->mail_domain_update($session_id, $client_id, $primary_id, $params);
	echo "Changed records: $affected_rows\n";

	$client->logout($session_id);
	echo "Logged out.\n";
} catch (SoapFault $e) {
	echo $client->__getLastResponse();
	die('SOAP Error: ' . $e->getMessage() . "\n");
}
