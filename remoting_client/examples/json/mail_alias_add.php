<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$client_id = 1;
$params = array(
	'server_id' => 1, // the server of the mail domain
	'source' => 'sales@example.com', // the alias address, no mailbox may have it
	'destination' => 'info@example.com', // the address of a mailbox
	'type' => 'alias', // always 'alias'
	'allow_send_as' => 'y', // the mailbox may send with the alias address
	'greylisting' => 'n',
	'active' => 'y'
);

$forwarding_id = remote_call('mail_alias_add', array('session_id' => $session_id, 'client_id' => $client_id, 'params' => $params));
echo "Alias ID: $forwarding_id\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
