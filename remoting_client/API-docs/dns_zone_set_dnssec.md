# dns_zone_set_dnssec

Enables DNSSEC for a primary DNS zone and sets its algorithm.

## Parameters

- `session_id`: the session ID returned by login
- `client_id`: the ID of the client that owns the zone; another client moves the zone to that client (0: keep the owner)
- `primary_id`: the ID of the zone
- `algo`: 'ECDSAP256SHA256', 'NSEC3RSASHA1' or 'NSEC3RSASHA1,ECDSAP256SHA256'
- `update_serial`: true increases the serial of the zone (optional, default false)

## Returns

The number of changed records (0 or 1).

## Notes

Needs the remote function dns_zone_set_status. The DNS server creates the keys, dnssec_info of dns_zone_get shows the key data afterwards.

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
	$algo = 'ECDSAP256SHA256';
	$update_serial = true;

	$affected_rows = $client->dns_zone_set_dnssec($session_id, $client_id, $primary_id, $algo, $update_serial);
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
$algo = 'ECDSAP256SHA256';
$update_serial = true;

$affected_rows = remote_call('dns_zone_set_dnssec', array('session_id' => $session_id, 'client_id' => $client_id, 'primary_id' => $primary_id, 'algo' => $algo, 'update_serial' => $update_serial));
echo "Changed records: $affected_rows\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
