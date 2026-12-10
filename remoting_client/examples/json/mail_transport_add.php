<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$client_id = 1;
$params = array(
	'server_id' => 1, // a mail server that is not a mirror
	'domain' => 'example.org', // a domain or an address; not a mail domain of the same server
	'transport' => 'smtp:[mail.example.net]', // 'name:nexthop', e.g. 'smtp:[host]:port', or 'error:text'
	'sort_order' => 5, // 1 to 10
	'active' => 'y'
);

$transport_id = remote_call('mail_transport_add', array('session_id' => $session_id, 'client_id' => $client_id, 'params' => $params));
echo "Transport ID: $transport_id\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
