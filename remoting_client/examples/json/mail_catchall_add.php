<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$client_id = 1;
$params = array(
	'server_id' => 1, // the server of the mail domain
	'source' => '@example.com', // '@' and the mail domain
	'destination' => 'info@example.com', // one address
	'type' => 'catchall', // always 'catchall'
	'allow_send_as' => 'n',
	'greylisting' => 'n',
	'active' => 'y'
);

$forwarding_id = remote_call('mail_catchall_add', array('session_id' => $session_id, 'client_id' => $client_id, 'params' => $params));
echo "Catchall ID: $forwarding_id\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
