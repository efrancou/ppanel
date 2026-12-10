# server_ip_add

Adds an IP address of a server (System > Server IP addresses). The addresses are offered for websites and the
web server configuration.

## Parameters

- `session_id`: the session ID returned by login
- `client_id`: the ID of the client the record belongs to (0: the admin)
- `params`: the fields of the IP address (see the example)

## Returns

The ID of the new IP address.

## Notes

Needs the remote permission "Server functions". Refused with permission_denied when
admin_allow_server_ip in security_settings.ini is 'no'.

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
		'server_id' => 1,
		'client_id' => 0, // 0: all clients, or the ID of the client that may use the address
		'ip_type' => 'IPv4', // 'IPv4' or 'IPv6'
		'ip_address' => '192.0.2.10', // unique
		'virtualhost' => 'y', // 'y': use the address for name based virtual hosts
		'virtualhost_port' => '80,443' // ports separated by commas
	);

	$ip_id = $client->server_ip_add($session_id, $client_id, $params);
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
	'server_id' => 1,
	'client_id' => 0, // 0: all clients, or the ID of the client that may use the address
	'ip_type' => 'IPv4', // 'IPv4' or 'IPv6'
	'ip_address' => '192.0.2.10', // unique
	'virtualhost' => 'y', // 'y': use the address for name based virtual hosts
	'virtualhost_port' => '80,443' // ports separated by commas
);

$ip_id = remote_call('server_ip_add', array('session_id' => $session_id, 'client_id' => $client_id, 'params' => $params));
echo "IP address ID: $ip_id\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
