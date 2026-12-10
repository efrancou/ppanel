# dns_zone_get_by_user

Returns the primary DNS zones of a client on a server.

## Parameters

- `session_id`: the session ID returned by login
- `client_id`: the ID of the client (must not be 0)
- `server_id`: the ID of the DNS server (must not be 0)

## Returns

An array of the zones with the fields id and origin; false when client_id or server_id is empty.

## Notes

Needs the remote function dns_zone_get.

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
	$server_id = 1;

	$zones = $client->dns_zone_get_by_user($session_id, $client_id, $server_id);
	print_r($zones);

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
$server_id = 1;

$zones = remote_call('dns_zone_get_by_user', array('session_id' => $session_id, 'client_id' => $client_id, 'server_id' => $server_id));
print_r($zones);

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
