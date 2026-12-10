<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$template_id = 1;

$template_record = remote_call('openvz_template_get', array('session_id' => $session_id, 'template_id' => $template_id));
print_r($template_record);

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
