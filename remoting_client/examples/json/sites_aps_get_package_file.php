<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$primary_id = 1;
$filename = 'icon.png';

$file_data = remote_call('sites_aps_get_package_file', array('session_id' => $session_id, 'primary_id' => $primary_id, 'filename' => $filename));
echo 'File size: ' . strlen(base64_decode($file_data)) . " bytes\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
