# databasequota_get_by_user

Returns the databases of a client with their quota and the size they use.

## Parameters

- `session_id`: the session ID returned by login
- `client_id`: the ID of the client (a reseller also gets the databases of its clients)

## Returns

An array of database records, each with the fields of the database and
  database_quota_raw (bytes, -1: unlimited), used_raw (bytes) and used_percentage.

## Notes

the used size is the one the database server reported last (monitor data), 0 until the first report.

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

	$databases = $client->databasequota_get_by_user($session_id, $client_id);
	print_r($databases);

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

$databases = remote_call('databasequota_get_by_user', array('session_id' => $session_id, 'client_id' => $client_id));
print_r($databases);

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
