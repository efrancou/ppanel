<?php
/**
 * client_get_by_customer_no
 *
 * Reads the client with a customer number.
 *
 * Parameters:
 * - session_id: the session ID returned by login
 * - customer_no: the customer number of the client
 *
 * Returns: the client record as array (password fields are left out).
 *
 * Notes: Fails with no_client_found when no client has this customer number.
 */

require 'soap_config.php';

$client = new SoapClient(null, $soap_options);

try {
	$session_id = $client->login($username, $password);
	echo "Logged in. Session ID: $session_id\n";

	//* Set the function parameters.
	$customer_no = 'example-1001';

	$client_record = $client->client_get_by_customer_no($session_id, $customer_no);
	print_r($client_record);

	$client->logout($session_id);
	echo "Logged out.\n";
} catch (SoapFault $e) {
	echo $client->__getLastResponse();
	die('SOAP Error: ' . $e->getMessage() . "\n");
}
