<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$client_id = 1;
$params = array(
	'server_id' => 1,
	'domain' => 'sub.example.com', // the full name of the subdomain
	'type' => 'subdomain',
	'parent_domain_id' => 1, // the ID of the website
	'subdomain' => 'none',
	'redirect_type' => '', // '' (no redirect), 'no', 'R', 'L', 'R,L', 'R=301,L', 'last', 'break', 'redirect', 'permanent' or 'proxy'
	'redirect_path' => '', // URL (https://...) or path in the website (/folder/) for a redirect
	'ssl_letsencrypt_exclude' => 'n', // 'y': not in the Let's Encrypt certificate of the website
	'active' => 'y'
);

$subdomain_id = remote_call('sites_web_subdomain_add', array('session_id' => $session_id, 'client_id' => $client_id, 'params' => $params));
echo "Subdomain ID: $subdomain_id\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
