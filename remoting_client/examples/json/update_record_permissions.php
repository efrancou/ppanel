<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$tablename = 'web_domain';
$index_field = 'domain_id';
$index_value = 1;
$permissions = array(
	'sys_perm_group' => 'riud'
);

$changed = remote_call('update_record_permissions', array('session_id' => $session_id, 'tablename' => $tablename, 'index_field' => $index_field, 'index_value' => $index_value, 'permissions' => $permissions));
echo 'Changed: ' . ($changed ? 'yes' : 'no') . "\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
