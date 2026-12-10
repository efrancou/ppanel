<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$client_id = 1;
$params = array(
	'server_id' => 1, // the server of the destination mail domain
	'source' => '@example.net', // the alias domain, '@' and the domain name
	'destination' => '@example.com', // the mail domain, '@' and the domain name
	'type' => 'aliasdomain', // always 'aliasdomain'
	'active' => 'y'
);

$forwarding_id = remote_call('mail_aliasdomain_add', array('session_id' => $session_id, 'client_id' => $client_id, 'params' => $params));
echo "Alias domain ID: $forwarding_id\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
