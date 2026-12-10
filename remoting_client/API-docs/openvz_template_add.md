# openvz_template_add

Adds a template for virtual servers (VServer > VM Templates): the resources and limits that virtual servers
made from it get.

## Parameters

- `session_id`: the session ID returned by login
- `client_id`: the ID of the client the record belongs to (0: the admin)
- `params`: the fields of the template (see the example)

## Returns

The ID of the new template.

## Notes

Needs the remote permission "OpenVZ VM functions".

## SOAP example

```php
<?php

require 'soap_config.php';

$client = new SoapClient(null, $soap_options);

try {
	$session_id = $client->login($username, $password);
	echo "Logged in. Session ID: $session_id\n";

	//* Set the function parameters.
	$client_id = 0;
	$params = array(
		'template_name' => 'Small',
		'diskspace' => 10, // GB
		'ram' => 256, // MB
		'ram_burst' => 512, // MB
		'cpu_units' => 1000,
		'cpu_num' => 4,
		'cpu_limit' => 400, // %
		'io_priority' => 4, // 0 to 7
		'hostname' => 'vm{VEID}.example.com', // {VEID} is replaced by the VEID of the virtual server
		'create_dns' => 'n',
		'nameserver' => '8.8.8.8 8.8.4.4', // IP addresses separated by spaces
		'active' => 'y',
		'description' => '',
		// resource limits: a number or 'unlimited', optionally as 'barrier:limit'
		'numproc' => '999999:999999',
		'numtcpsock' => '7999992:7999992',
		'numothersock' => '7999992:7999992',
		'vmguarpages' => '65536:unlimited',
		'kmemsize' => '2147483646:2147483646',
		'tcpsndbuf' => '214748160:396774400',
		'tcprcvbuf' => '214748160:396774400',
		'othersockbuf' => '214748160:396774400',
		'dgramrcvbuf' => '214748160:396774400',
		'oomguarpages' => '65536:65536',
		'privvmpages' => '131072:139264',
		'lockedpages' => '999999:999999',
		'shmpages' => '65536:65536',
		'physpages' => '0:2147483647',
		'numfile' => '23999976:23999976',
		'avnumproc' => '180:180',
		'numflock' => '999999:999999',
		'numpty' => '500000:500000',
		'numsiginfo' => '999999:999999',
		'dcachesize' => '2147483646:2147483646',
		'numiptent' => '999999:999999',
		'swappages' => '256000:256000',
		'capability' => '', // 'name:on' / 'name:off' separated by spaces
		'features' => '', // 'name:on' / 'name:off' separated by spaces
		'iptables' => '', // iptables module names separated by spaces
		'custom' => '' // additional OpenVZ config lines KEY="value"
	);

	$template_id = $client->openvz_template_add($session_id, $client_id, $params);
	echo "Template ID: $template_id\n";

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
$client_id = 0;
$params = array(
	'template_name' => 'Small',
	'diskspace' => 10, // GB
	'ram' => 256, // MB
	'ram_burst' => 512, // MB
	'cpu_units' => 1000,
	'cpu_num' => 4,
	'cpu_limit' => 400, // %
	'io_priority' => 4, // 0 to 7
	'hostname' => 'vm{VEID}.example.com', // {VEID} is replaced by the VEID of the virtual server
	'create_dns' => 'n',
	'nameserver' => '8.8.8.8 8.8.4.4', // IP addresses separated by spaces
	'active' => 'y',
	'description' => '',
	// resource limits: a number or 'unlimited', optionally as 'barrier:limit'
	'numproc' => '999999:999999',
	'numtcpsock' => '7999992:7999992',
	'numothersock' => '7999992:7999992',
	'vmguarpages' => '65536:unlimited',
	'kmemsize' => '2147483646:2147483646',
	'tcpsndbuf' => '214748160:396774400',
	'tcprcvbuf' => '214748160:396774400',
	'othersockbuf' => '214748160:396774400',
	'dgramrcvbuf' => '214748160:396774400',
	'oomguarpages' => '65536:65536',
	'privvmpages' => '131072:139264',
	'lockedpages' => '999999:999999',
	'shmpages' => '65536:65536',
	'physpages' => '0:2147483647',
	'numfile' => '23999976:23999976',
	'avnumproc' => '180:180',
	'numflock' => '999999:999999',
	'numpty' => '500000:500000',
	'numsiginfo' => '999999:999999',
	'dcachesize' => '2147483646:2147483646',
	'numiptent' => '999999:999999',
	'swappages' => '256000:256000',
	'capability' => '', // 'name:on' / 'name:off' separated by spaces
	'features' => '', // 'name:on' / 'name:off' separated by spaces
	'iptables' => '', // iptables module names separated by spaces
	'custom' => '' // additional OpenVZ config lines KEY="value"
);

$template_id = remote_call('openvz_template_add', array('session_id' => $session_id, 'client_id' => $client_id, 'params' => $params));
echo "Template ID: $template_id\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
