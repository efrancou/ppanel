<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$client_id = 1;
$params = array(
	'server_id' => 1, // a mail server that is not a mirror
	'priority' => 5, // 1 (lowest) to 10 (highest)
	'policy_id' => 0, // 0: inherit the policy, or the ID of a policy (mail_policy_add)
	'email' => 'info@example.com', // an address, 'user@', '@domain' for a whole domain, or '@' for all
	'fullname' => 'info@example.com', // a name for the list in the panel
	'local' => 'Y' // 'Y' or 'N'
);

$spamfilter_user_id = remote_call('mail_spamfilter_user_add', array('session_id' => $session_id, 'client_id' => $client_id, 'params' => $params));
echo "Spamfilter user ID: $spamfilter_user_id\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
