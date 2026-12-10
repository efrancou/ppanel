# dns_zone_add

Adds a primary DNS zone (without records; dns_templatezone_add creates a zone with the records of a template).

## Parameters

- `session_id`: the session ID returned by login
- `client_id`: the ID of the client that owns the zone (0: the admin)
- `params`: the fields of the zone (see the example; fields that are not sent get the default of the panel form)

## Returns

The ID of the new zone.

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
		'origin' => 'example.com.', // the zone name, a trailing dot is added when missing
		'ns' => 'ns1.example.com.', // the primary name server (a host name, not an IP address)
		'mbox' => 'hostmaster.example.com.', // the mailbox of the zone admin, @ written as .
		'serial' => 2026110701, // YYYYMMDDnn
		'refresh' => 7200, // seconds
		'retry' => 540, // seconds
		'expire' => 604800, // seconds
		'minimum' => 3600, // seconds
		'ttl' => 3600, // seconds
		'xfer' => '', // IP addresses or networks that may transfer the zone, comma separated
		'also_notify' => '', // IP addresses to notify on changes, comma separated
		'update_acl' => '', // allow-update list: IP addresses, networks, key <name> or ACL names
		'active' => 'Y', // 'Y' or 'N'
		'dnssec_wanted' => 'N', // 'Y' signs the zone with DNSSEC
		'dnssec_algo' => 'ECDSAP256SHA256' // 'ECDSAP256SHA256', 'NSEC3RSASHA1' or both, comma separated
	);

	$zone_id = $client->dns_zone_add($session_id, $client_id, $params);
	echo "Zone ID: $zone_id\n";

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
	'origin' => 'example.com.', // the zone name, a trailing dot is added when missing
	'ns' => 'ns1.example.com.', // the primary name server (a host name, not an IP address)
	'mbox' => 'hostmaster.example.com.', // the mailbox of the zone admin, @ written as .
	'serial' => 2026110701, // YYYYMMDDnn
	'refresh' => 7200, // seconds
	'retry' => 540, // seconds
	'expire' => 604800, // seconds
	'minimum' => 3600, // seconds
	'ttl' => 3600, // seconds
	'xfer' => '', // IP addresses or networks that may transfer the zone, comma separated
	'also_notify' => '', // IP addresses to notify on changes, comma separated
	'update_acl' => '', // allow-update list: IP addresses, networks, key <name> or ACL names
	'active' => 'Y', // 'Y' or 'N'
	'dnssec_wanted' => 'N', // 'Y' signs the zone with DNSSEC
	'dnssec_algo' => 'ECDSAP256SHA256' // 'ECDSAP256SHA256', 'NSEC3RSASHA1' or both, comma separated
);

$zone_id = remote_call('dns_zone_add', array('session_id' => $session_id, 'client_id' => $client_id, 'params' => $params));
echo "Zone ID: $zone_id\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
