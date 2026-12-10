<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$domain = 'example.com';

$mail_domains = remote_call('mail_domain_get_by_domain', array('session_id' => $session_id, 'domain' => $domain));
print_r($mail_domains);

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
