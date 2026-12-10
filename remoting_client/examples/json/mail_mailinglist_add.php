<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$client_id = 1;
$params = array(
	'server_id' => 1, // a mail server that is not a mirror
	'domain' => 'example.com',
	'listname' => 'examplelist', // lower case letters, digits and . - _ +
	'email' => 'info@example.com', // the address of the list administrator
	'password' => 'Example-Pass-123' // the password of the list administrator
);

$mailinglist_id = remote_call('mail_mailinglist_add', array('session_id' => $session_id, 'client_id' => $client_id, 'params' => $params));
echo "Mailing list ID: $mailinglist_id\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
