<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$client_id = 1;
$params = array(
	'server_id' => 1, // a mail server that is not a mirror
	'source' => 'spammer@example.net', // 'client': a host name or IP address, otherwise an address, 'user@', '@domain' or a domain
	'type' => 'sender', // 'recipient', 'sender' or 'client'
	'access' => 'REJECT', // 'REJECT', 'DISCARD', 'HOLD', 'DEFER', another Postfix access action or a 4xx/5xx code, optionally with a text
	'active' => 'y'
);

$access_id = remote_call('mail_blacklist_add', array('session_id' => $session_id, 'client_id' => $client_id, 'params' => $params));
echo "Blacklist entry ID: $access_id\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
