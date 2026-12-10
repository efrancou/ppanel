<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$client_id = 1;
$template_id = 1;

$assigned_template_id = remote_call('client_template_additional_add', array('session_id' => $session_id, 'client_id' => $client_id, 'template_id' => $template_id));
echo "Assignment ID: $assigned_template_id\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
