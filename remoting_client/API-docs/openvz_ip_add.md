# openvz_ip_add

Adds an IP address to the IP addresses for virtual servers (VServer > IP addresses).

## Parameters

- `session_id`: the session ID returned by login
- `client_id`: the ID of the client the record belongs to (0: the admin)
- `params`: the fields of the IP address (see the example)

## Returns

The ID of the new IP address.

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
		'server_id' => 1, // an OpenVZ server
		'ip_address' => '192.0.2.20', // IPv4 or IPv6 address, unique
		'vm_id' => 0, // 0: not assigned, or the ID of the virtual server that uses it
		'reserved' => 'n' // 'y': not given to new virtual servers
	);

	$ip_id = $client->openvz_ip_add($session_id, $client_id, $params);
	echo "IP address ID: $ip_id\n";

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
	'server_id' => 1, // an OpenVZ server
	'ip_address' => '192.0.2.20', // IPv4 or IPv6 address, unique
	'vm_id' => 0, // 0: not assigned, or the ID of the virtual server that uses it
	'reserved' => 'n' // 'y': not given to new virtual servers
);

$ip_id = remote_call('openvz_ip_add', array('session_id' => $session_id, 'client_id' => $client_id, 'params' => $params));
echo "IP address ID: $ip_id\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
