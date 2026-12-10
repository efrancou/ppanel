<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$client_id = 1;
$template_id = 1;
$domain = 'example.org';
$ip = '192.0.2.10';
$ns1 = 'ns1.example.com';
$ns2 = 'ns2.example.com';
$email = 'hostmaster@example.org';
$ipv6 = '2001:db8::10';

$zone_created = remote_call('dns_templatezone_add', array('session_id' => $session_id, 'client_id' => $client_id, 'template_id' => $template_id, 'domain' => $domain, 'ip' => $ip, 'ns1' => $ns1, 'ns2' => $ns2, 'email' => $email, 'ipv6' => $ipv6));
echo "Zone created: " . ($zone_created ? 'yes' : 'no') . "\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
