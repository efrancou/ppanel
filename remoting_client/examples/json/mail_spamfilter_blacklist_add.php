<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$client_id = 1;
$params = array(
	'server_id' => 1, // the server of the spamfilter user
	'rid' => 1, // the ID of the spamfilter user (mail_spamfilter_user_add)
	'email' => 'spammer@example.net', // the sender: an address, '@' and a domain, or a domain
	'priority' => 5, // 1 (lowest) to 10 (highest)
	'active' => 'y'
);

$wblist_id = remote_call('mail_spamfilter_blacklist_add', array('session_id' => $session_id, 'client_id' => $client_id, 'params' => $params));
echo "Blacklist entry ID: $wblist_id\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
