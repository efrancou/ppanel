# dns_slave_add

Adds a secondary DNS zone (the server transfers the zone from its primary name server).

## Parameters

- `session_id`: the session ID returned by login
- `client_id`: the ID of the client that owns the zone (0: the admin)
- `params`: the fields of the zone (see the example; fields that are not sent get the default of the panel form)

## Returns

The ID of the new secondary zone.

## Notes

Needs the remote function dns_zone_add.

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
		'server_id' => 1, // the ID of the DNS server
		'origin' => 'example.net.', // the zone name with a trailing dot
		'ns' => '192.0.2.53', // the IP address of the primary name server
		'xfer' => '192.0.2.53', // IP addresses or networks that may transfer the zone from this server, comma separated
		'active' => 'Y' // 'Y' or 'N'
	);

	$zone_id = $client->dns_slave_add($session_id, $client_id, $params);
	echo "Secondary zone ID: $zone_id\n";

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
	'server_id' => 1, // the ID of the DNS server
	'origin' => 'example.net.', // the zone name with a trailing dot
	'ns' => '192.0.2.53', // the IP address of the primary name server
	'xfer' => '192.0.2.53', // IP addresses or networks that may transfer the zone from this server, comma separated
	'active' => 'Y' // 'Y' or 'N'
);

$zone_id = remote_call('dns_slave_add', array('session_id' => $session_id, 'client_id' => $client_id, 'params' => $params));
echo "Secondary zone ID: $zone_id\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
