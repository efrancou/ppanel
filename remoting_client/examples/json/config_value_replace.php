<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$group = 'example';
$name = 'last_sync';
$value = '2026-01-02 12:00:00';

$replaced = remote_call('config_value_replace', array('session_id' => $session_id, 'group' => $group, 'name' => $name, 'value' => $value));
echo 'Set: ' . ($replaced ? 'yes' : 'no') . "\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
