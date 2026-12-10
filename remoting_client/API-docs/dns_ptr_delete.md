# dns_ptr_delete

Deletes a PTR record (the host name of an address; normally in a reverse zone like 2.0.192.in-addr.arpa.).

## Parameters

- `session_id`: the session ID returned by login
- `primary_id`: the ID of the PTR record
- `update_serial`: true increases the serial of the zone (optional, default false)

## Returns

The number of deleted records (0 or 1).

## Notes

The ID of a record of another type is refused with invalid_id.

## SOAP example

```php
<?php

require 'soap_config.php';

$client = new SoapClient(null, $soap_options);

try {
	$session_id = $client->login($username, $password);
	echo "Logged in. Session ID: $session_id\n";

	//* Set the function parameters.
	$primary_id = 1;
	$update_serial = true;

	$affected_rows = $client->dns_ptr_delete($session_id, $primary_id, $update_serial);
	echo "Deleted records: $affected_rows\n";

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
$primary_id = 1;
$update_serial = true;

$affected_rows = remote_call('dns_ptr_delete', array('session_id' => $session_id, 'primary_id' => $primary_id, 'update_serial' => $update_serial));
echo "Deleted records: $affected_rows\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
