<?php
/**
 * mail_domain_get_by_domain
 *
 * Returns the mail domain records with the given domain name.
 *
 * Parameters:
 * - session_id: the session ID returned by login
 * - domain: the domain name, e.g. example.com
 *
 * Returns: an array of mail domain records (empty when no mail domain has this name).
 */

require 'soap_config.php';

$client = new SoapClient(null, $soap_options);

try {
	$session_id = $client->login($username, $password);
	echo "Logged in. Session ID: $session_id\n";

	//* Set the function parameters.
	$domain = 'example.com';

	$mail_domains = $client->mail_domain_get_by_domain($session_id, $domain);
	print_r($mail_domains);

	$client->logout($session_id);
	echo "Logged out.\n";
} catch (SoapFault $e) {
	echo $client->__getLastResponse();
	die('SOAP Error: ' . $e->getMessage() . "\n");
}
