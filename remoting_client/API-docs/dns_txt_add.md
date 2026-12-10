# dns_txt_add

Adds a TXT record (free text, e.g. a site verification) to a DNS zone.

## Parameters

- `session_id`: the session ID returned by login
- `client_id`: the ID of a client (0: the admin); the record gets the owner of its zone
- `params`: the fields of the record (see the example; fields that are not sent get the default of the panel form)
- `update_serial`: true increases the serial of the zone (optional, default false)

## Returns

The ID of the new record.

## Notes

server_id is taken from the zone, the type is set by the function and the change time to the current time.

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
		'zone' => 1, // the ID of the DNS zone
		'name' => 'example.com.', // relative to the zone, or the full name with a trailing dot
		'data' => 'site-verification=abc123', // the text; the server writes it inside quotes, so quotes and backslashes in it are escaped (\" and \\), several strings are written as a" "b
		'ttl' => 3600, // seconds, at least 60
		'active' => 'Y' // 'Y' or 'N'
	);
	$update_serial = true;

	$record_id = $client->dns_txt_add($session_id, $client_id, $params, $update_serial);
	echo "Record ID: $record_id\n";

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
	'zone' => 1, // the ID of the DNS zone
	'name' => 'example.com.', // relative to the zone, or the full name with a trailing dot
	'data' => 'site-verification=abc123', // the text; the server writes it inside quotes, so quotes and backslashes in it are escaped (\" and \\), several strings are written as a" "b
	'ttl' => 3600, // seconds, at least 60
	'active' => 'Y' // 'Y' or 'N'
);
$update_serial = true;

$record_id = remote_call('dns_txt_add', array('session_id' => $session_id, 'client_id' => $client_id, 'params' => $params, 'update_serial' => $update_serial));
echo "Record ID: $record_id\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
