<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$client_id = 1;
$new_password = 'Example-Pass-123';

$changed = remote_call('client_change_password', array('session_id' => $session_id, 'client_id' => $client_id, 'new_password' => $new_password));
echo 'Password changed: ' . ($changed ? 'yes' : 'no') . "\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
