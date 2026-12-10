<?php
/**
 * login
 *
 * Logs a remote user (System > Remote Users) in and starts a session for the other functions of the remote API.
 *
 * Parameters:
 * - username: the user name of the remote user
 * - password: the password of the remote user
 *
 * Returns: the session ID. It is passed as session_id to the other functions and is valid for 30 minutes.
 *
 * Notes: The login is refused (login_failed) for a wrong user name or password and for an address that is not
 * allowed for the remote user. More than 10 failed logins within 5 minutes from one address give
 * login_failure_limit. End the session with logout. The username and password of the examples are set in
 * soap_config.php and json/json_config.php.
 */

require 'soap_config.php';

$client = new SoapClient(null, $soap_options);

try {
	$session_id = $client->login($username, $password);
	echo "Logged in. Session ID: $session_id\n";

	$client->logout($session_id);
	echo "Logged out.\n";
} catch (SoapFault $e) {
	echo $client->__getLastResponse();
	die('SOAP Error: ' . $e->getMessage() . "\n");
}
