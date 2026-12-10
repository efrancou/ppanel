# mail_forward_update

Changes an email forward.

## Parameters

- `session_id`: the session ID returned by login
- `client_id`: not used, the record keeps the owner of its mail domain (remote API v1: a client ID > 0 becomes the owner)
- `primary_id`: the ID of the forward
- `params`: the fields to change (fields that are not sent keep their value)

## Returns

The number of changed records (0 when nothing changed).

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
		'destination' => 'someone@example.net, someone-else@example.net' // one or more addresses, separated by commas
	);

	$affected_rows = $client->mail_forward_update($session_id, $client_id, $primary_id, $params);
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
	'destination' => 'someone@example.net, someone-else@example.net' // one or more addresses, separated by commas
);

$affected_rows = remote_call('mail_forward_update', array('session_id' => $session_id, 'client_id' => $client_id, 'primary_id' => $primary_id, 'params' => $params));
echo "Changed records: $affected_rows\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
