<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$client_id = 1;
$params = array(
	'domain' => 'shop.example.com'
);

$domain_id = remote_call('domains_domain_add', array('session_id' => $session_id, 'client_id' => $client_id, 'params' => $params));
echo "Domain ID: $domain_id\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
