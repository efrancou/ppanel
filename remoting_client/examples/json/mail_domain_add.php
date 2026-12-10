<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$client_id = 1;
$params = array(
	'server_id' => 1, // a mail server that is not a mirror
	'domain' => 'example.com',
	'dkim' => 'n', // 'y': sign the outgoing mail with DKIM, needs 'dkim_private' (a PEM private key)
	'dkim_selector' => 'default',
	'relay_host' => '', // empty or next hops like '[mail.example.net]:587'
	'relay_user' => '',
	'relay_pass' => '',
	'local_delivery' => 'y', // 'n': the mail of the domain is not delivered to local mailboxes
	'active' => 'y'
);

$domain_id = remote_call('mail_domain_add', array('session_id' => $session_id, 'client_id' => $client_id, 'params' => $params));
echo "Mail domain ID: $domain_id\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
