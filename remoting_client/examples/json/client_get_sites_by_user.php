<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$sys_userid = 1;
$sys_groupid = '1'; // one group ID or a comma list, e.g. '1,2'

$sites = remote_call('client_get_sites_by_user', array('session_id' => $session_id, 'sys_userid' => $sys_userid, 'sys_groupid' => $sys_groupid));
print_r($sites);

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
