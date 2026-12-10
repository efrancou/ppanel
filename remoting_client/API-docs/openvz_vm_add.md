# openvz_vm_add

Adds a virtual server (OpenVZ container) as in the panel: it gets the next free VEID, the values of its VM
template, its IP address and the OpenVZ config; with create_dns also a DNS record.

## Parameters

- `session_id`: the session ID returned by login
- `client_id`: the ID of the client the virtual server belongs to (0: the admin)
- `params`: the fields of the virtual server (see the example). The resource fields are replaced by the values of the VM template.

## Returns

The ID of the new virtual server.

## Notes

Needs the remote permission "OpenVZ VM functions". ip_address must be an OpenVZ IP of the server that
is not reserved and not used (see openvz_get_free_ip, openvz_ip_add). openvz_vm_add_from_template fills most
fields from the templates.

## SOAP example

```php
<?php

require 'soap_config.php';

$client = new SoapClient(null, $soap_options);

try {
	$session_id = $client->login($username, $password);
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

	$vm_id = $client->openvz_vm_add($session_id, $client_id, $params);
	echo "Virtual server ID: $vm_id\n";

	$client->logout($session_id);
	echo "Logged out.\n";
} catch (SoapFault $e) {
	echo $client->__getLastResponse();
	die('SOAP Error: ' . $e->getMessage() . "\n");
}
```

## JSON example

```php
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
```

[All functions](README.md)
