# dns_ns_get

Returns an NS record (a name server of the name; below the zone name it delegates a subzone).

## Parameters

- `session_id`: the session ID returned by login
- `primary_id`: the ID of the NS record; -1 returns all NS records, an array of field => value works as filter (e.g. array('zone' => 1); % as wildcard)

## Returns

The record as an array (an empty array when it does not exist, null for a record of another type), or an array of records for -1 or a filter.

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

	$record = $client->dns_ns_get($session_id, $primary_id);
	print_r($record);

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

$record = remote_call('dns_ns_get', array('session_id' => $session_id, 'primary_id' => $primary_id));
print_r($record);

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
