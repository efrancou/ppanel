<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$section = 'misc';
$key = 'use_loadindicator';

$config_value = remote_call('system_config_get', array('session_id' => $session_id, 'section' => $section, 'key' => $key));
print_r($config_value);
echo "\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
