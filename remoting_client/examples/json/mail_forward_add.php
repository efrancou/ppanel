<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$client_id = 1;
$params = array(
	'server_id' => 1, // the server of the mail domain
	'source' => 'contact@example.com',
	'destination' => 'someone@example.net', // one or more addresses, separated by commas
	'type' => 'forward', // always 'forward'
	'allow_send_as' => 'n', // the destination mailboxes may send with the source address
	'greylisting' => 'n',
	'active' => 'y'
);

$forwarding_id = remote_call('mail_forward_add', array('session_id' => $session_id, 'client_id' => $client_id, 'params' => $params));
echo "Forward ID: $forwarding_id\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
