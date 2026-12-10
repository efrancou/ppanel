<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$server_id = 1;
$php = 'php-fpm';
$get_full_data = false;

$php_versions = remote_call('server_get_php_versions', array('session_id' => $session_id, 'server_id' => $server_id, 'php' => $php, 'get_full_data' => $get_full_data));
print_r($php_versions);

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
