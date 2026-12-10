<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$client_id = 1;
$params = array(
	'server_id' => 1, // the server of the destination mailbox
	'type' => 'imapssl', // 'pop3', 'imap', 'pop3ssl' or 'imapssl'
	'source_server' => 'mail.example.net', // host name or IPv4 address
	'source_username' => 'info@example.net',
	'source_password' => 'Example-Pass-123',
	'source_delete' => 'n', // 'y': delete the fetched mail on the source server
	'source_read_all' => 'y', // 'n': fetch only the unread mail
	'destination' => 'info@example.com', // the address of a mailbox
	'active' => 'y'
);

$mailget_id = remote_call('mail_fetchmail_add', array('session_id' => $session_id, 'client_id' => $client_id, 'params' => $params));
echo "Fetchmail ID: $mailget_id\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
