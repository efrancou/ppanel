# sites_database_get_all_by_user

Returns all databases of a client with their users.

## Parameters

- `session_id`: the session ID returned by login
- `client_id`: the ID of the client

## Returns

An array of records with database_id, database_name, database_user_id, database_ro_user_id and
  database_user (the name of the read/write user).

## Notes

needs the remote permission of sites_database_get.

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

	$databases = $client->sites_database_get_all_by_user($session_id, $client_id);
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

$databases = remote_call('sites_database_get_all_by_user', array('session_id' => $session_id, 'client_id' => $client_id));
print_r($databases);

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
