<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$customer_no = 'example-1001';

$client_record = remote_call('client_get_by_customer_no', array('session_id' => $session_id, 'customer_no' => $customer_no));
print_r($client_record);

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
