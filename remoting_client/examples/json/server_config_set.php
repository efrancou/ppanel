<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$server_id = 1;
$section = 'server';
$key = 'monitor_system_updates';
$value = 'y'; // 'y' or 'n'

$changed = remote_call('server_config_set', array('session_id' => $session_id, 'server_id' => $server_id, 'section' => $section, 'key' => $key, 'value' => $value));
echo 'Changed: ' . ($changed ? 'yes' : 'no') . "\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
