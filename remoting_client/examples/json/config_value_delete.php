<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$group = 'example';
$name = 'last_sync';

$deleted = remote_call('config_value_delete', array('session_id' => $session_id, 'group' => $group, 'name' => $name));
echo 'Deleted: ' . ($deleted ? 'yes' : 'no') . "\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
