<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$client_id = 1;
$params = array(
	'server_id' => 1, // an OpenVZ server
	'veid' => 101, // replaced by the next free VEID
	'ostemplate_id' => 1, // the ID of an OS template
	'template_id' => 1, // the ID of a VM template
	'ip_address' => '192.0.2.20', // a free OpenVZ IP address of the server
	'hostname' => 'vm1.example.com',
	'vm_password' => 'Example-Pass-123', // root password of the virtual server
	'start_boot' => 'y', // start when the host boots
	'bootorder' => 1,
	'active' => 'y',
	'active_until_date' => '', // empty or a date (YYYY-MM-DD)
	'description' => '',
	'create_dns' => 'n', // 'y': add a DNS A record for the hostname
	'diskspace' => 10, // GB
	'ram' => 256, // MB
	'ram_burst' => 512, // MB
	'cpu_units' => 1000,
	'cpu_num' => 4,
	'cpu_limit' => 400, // %
	'io_priority' => 4, // 0 to 7
	'nameserver' => '8.8.8.8 8.8.4.4', // IP addresses separated by spaces
	'capability' => '', // 'name:on' / 'name:off' separated by spaces
	'features' => '', // 'name:on' / 'name:off' separated by spaces
	'iptables' => '', // iptables module names separated by spaces
	'custom' => '' // additional OpenVZ config lines KEY="value"
);

$vm_id = remote_call('openvz_vm_add', array('session_id' => $session_id, 'client_id' => $client_id, 'params' => $params));
echo "Virtual server ID: $vm_id\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
