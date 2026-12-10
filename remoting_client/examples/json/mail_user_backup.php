<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$primary_id = 1;
$action_type = 'backup_restore_mail'; // 'backup_restore_mail' or 'backup_delete_mail'

$action_added = remote_call('mail_user_backup', array('session_id' => $session_id, 'primary_id' => $primary_id, 'action_type' => $action_type));
echo "Action added: " . ($action_added ? 'yes' : 'no') . "\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
