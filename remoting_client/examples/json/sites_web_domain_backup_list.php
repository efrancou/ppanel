<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$site_id = 1;

$backups = remote_call('sites_web_domain_backup_list', array('session_id' => $session_id, 'site_id' => $site_id));
print_r($backups);

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
