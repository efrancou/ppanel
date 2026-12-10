<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$section = 'misc';
$key = 'use_loadindicator';
$value = 'y'; // 'y' or 'n'

$changed = remote_call('system_config_set', array('session_id' => $session_id, 'section' => $section, 'key' => $key, 'value' => $value));
echo 'Changed: ' . ($changed ? 'yes' : 'no') . "\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
