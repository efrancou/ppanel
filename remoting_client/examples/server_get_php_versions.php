<?php
/**
 * server_get_php_versions
 *
 * Lists the additional PHP versions of a server (System > Additional PHP Versions) for a PHP mode.
 *
 * Parameters:
 * - session_id: the session ID returned by login
 * - server_id: the ID of the server
 * - php: the PHP mode: 'php-fpm' or 'fast-cgi' ('hhvm' on nginx servers lists the PHP-FPM versions)
 * - get_full_data: true: the full records; false: a string per version, "name:init script:ini dir:pool dir" for
 *   PHP-FPM or "name:binary:ini dir" for Fast-CGI (optional, default false)
 *
 * Returns: an array of PHP versions; only versions that are available to all clients are listed.
 *
 * Notes: Needs the remote permission "Server functions".
 */

require 'soap_config.php';

$client = new SoapClient(null, $soap_options);

try {
	$session_id = $client->login($username, $password);
	echo "Logged in. Session ID: $session_id\n";

	//* Set the function parameters.
	$server_id = 1;
	$php = 'php-fpm';
	$get_full_data = false;

	$php_versions = $client->server_get_php_versions($session_id, $server_id, $php, $get_full_data);
	print_r($php_versions);

	$client->logout($session_id);
	echo "Logged out.\n";
} catch (SoapFault $e) {
	echo $client->__getLastResponse();
	die('SOAP Error: ' . $e->getMessage() . "\n");
}
