<?php
/**
 * sites_web_vhost_aliasdomain_update
 *
 * Changes an alias domain with its own folder in a website.
 *
 * Parameters:
 * - session_id: the session ID returned by login
 * - client_id: not used, the record keeps the owner of its website (with $conf['remote_api_version'] = 1: the record
 *   moves to this client)
 * - primary_id: the ID of the alias domain
 * - params: the fields to change (fields that are not sent keep their value), see sites_web_vhost_aliasdomain_add
 *
 * Returns: the number of changed records (0 when nothing changed).
 *
 * Notes: The ID of another web domain type is refused (invalid_id). A new parent_domain_id moves the alias domain to
 * that website (document root, user and owner of that website). Needs the remote permission of
 * sites_web_aliasdomain_update.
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
		'custom_php_ini' => 'memory_limit = 256M'
	);

	$affected_rows = $client->sites_web_vhost_aliasdomain_update($session_id, $client_id, $primary_id, $params);
	echo "Changed records: $affected_rows\n";

	$client->logout($session_id);
	echo "Logged out.\n";
} catch (SoapFault $e) {
	echo $client->__getLastResponse();
	die('SOAP Error: ' . $e->getMessage() . "\n");
}
