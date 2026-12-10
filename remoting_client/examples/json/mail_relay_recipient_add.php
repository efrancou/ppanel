<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$client_id = 1;
$params = array(
	'server_id' => 1, // a mail server that is not a mirror
	'source' => 'info@example.com', // an address or '@' and a domain
	'access' => 'OK', // always 'OK'
	'active' => 'y'
);

$relay_recipient_id = remote_call('mail_relay_recipient_add', array('session_id' => $session_id, 'client_id' => $client_id, 'params' => $params));
echo "Relay recipient ID: $relay_recipient_id\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
