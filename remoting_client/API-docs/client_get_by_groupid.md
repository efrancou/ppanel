# client_get_by_groupid

Reads the client of a group (the sys_groupid of the records of a client).

## Parameters

- `session_id`: the session ID returned by login
- `group_id`: the ID of the group of the client (see client_get_groupid)

## Returns

The client record as array, as client_get returns it.

## Notes

Needs the remote permission "Client functions" (client_get_id and client_get). Fails with
no_group_found when the group belongs to no client.

## SOAP example

```php
<?php

require 'soap_config.php';

$client = new SoapClient(null, $soap_options);

try {
	$session_id = $client->login($username, $password);
	echo "Logged in. Session ID: $session_id\n";

	//* Set the function parameters.
	$group_id = 1;

	$client_record = $client->client_get_by_groupid($session_id, $group_id);
	print_r($client_record);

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
$group_id = 1;

$client_record = remote_call('client_get_by_groupid', array('session_id' => $session_id, 'group_id' => $group_id));
print_r($client_record);

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
