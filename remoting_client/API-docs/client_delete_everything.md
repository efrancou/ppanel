# client_delete_everything

Deletes a client together with all its records: websites, databases, FTP, shell and WebDAV users, cron jobs,
mail domains and mailboxes, DNS zones, sub-clients and more.

## Parameters

- `session_id`: the session ID returned by login
- `client_id`: the ID of the client

## Returns

The number of deleted client records.

## Notes

Needs the remote permission "Client functions" (client_delete_everything and client_delete). The
records are deleted on the servers by the next server.sh run.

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

	$affected_rows = $client->client_delete_everything($session_id, $client_id);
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
$client_id = 1;

$affected_rows = remote_call('client_delete_everything', array('session_id' => $session_id, 'client_id' => $client_id));
echo "Deleted records: $affected_rows\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
