<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$client_id = 1;
$primary_id = 1;
$params = array(
	'ssh_rsa' => 'ssh-ed25519 AAAAC3NzaC1lZDI1NTE5AAAAIE4iVyqrSD9VVmmAZtwMENKquqx0WyLWHl2qQZOCSURK info@example.com' // public keys, one per line
);

$affected_rows = remote_call('sites_shell_user_update', array('session_id' => $session_id, 'client_id' => $client_id, 'primary_id' => $primary_id, 'params' => $params));
echo "Changed records: $affected_rows\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
