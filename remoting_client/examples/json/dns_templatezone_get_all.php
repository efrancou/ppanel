<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

$templates = remote_call('dns_templatezone_get_all', array('session_id' => $session_id));
print_r($templates);

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
