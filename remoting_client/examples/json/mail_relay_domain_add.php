<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$client_id = 1;
$params = array(
	'server_id' => 1, // a mail server that is not a mirror
	'domain' => 'example.com',
	'access' => 'OK',
	'active' => 'y'
);

$relay_domain_id = remote_call('mail_relay_domain_add', array('session_id' => $session_id, 'client_id' => $client_id, 'params' => $params));
echo "Relay domain ID: $relay_domain_id\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
