<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$client_id = 1;
$params = array(
	'mailuser_id' => 1, // the ID of the mailbox
	'rulename' => 'Example newsletter',
	'source' => 'From', // 'Subject', 'From', 'To', 'List-Id', 'Header' or 'Size'
	'op' => 'contains', // 'contains', 'is', 'begins', 'ends', 'regex', 'localpart' or 'domain'
	'searchterm' => 'newsletter@example.net',
	'action' => 'move', // 'move', 'delete', 'keep' or 'reject'
	'target' => 'Junk', // the folder for 'move', a relative folder name like 'Junk' or 'Archive/2026'
	'active' => 'y'
);

$filter_id = remote_call('mail_user_filter_add', array('session_id' => $session_id, 'client_id' => $client_id, 'params' => $params));
echo "Filter ID: $filter_id\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
