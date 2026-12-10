# dns_zone_update

Changes a primary DNS zone.

## Parameters

- `session_id`: the session ID returned by login
- `client_id`: the ID of the client that owns the zone; another client moves the zone and its records to that client (0: keep the owner)
- `primary_id`: the ID of the zone
- `params`: the fields that change (fields that are not sent keep their value)

## Returns

The number of changed records (0 or 1).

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
	$primary_id = 1;
	$params = array(
		'ttl' => 7200,
		'xfer' => '192.0.2.53' // IP addresses or networks that may transfer the zone, comma separated
	);

	$affected_rows = $client->dns_zone_update($session_id, $client_id, $primary_id, $params);
	echo "Changed records: $affected_rows\n";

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
$primary_id = 1;
$params = array(
	'ttl' => 7200,
	'xfer' => '192.0.2.53' // IP addresses or networks that may transfer the zone, comma separated
);

$affected_rows = remote_call('dns_zone_update', array('session_id' => $session_id, 'client_id' => $client_id, 'primary_id' => $primary_id, 'params' => $params));
echo "Changed records: $affected_rows\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
