# client_update

Changes a client or reseller.

## Parameters

- `session_id`: the session ID returned by login
- `client_id`: the ID of the client
- `reseller_id`: the ID of the reseller of the client (0: no reseller); used when the client has no parent_client_id
- `params`: the fields to change, see client_add (fields that are not sent keep their value). For a reseller also send its limit_client, the record is checked with the reseller form only then.

## Returns

The number of changed records.

## Notes

Without password the password stays. template_additional is only changed when it is sent. locked and
canceled lock or cancel the client (its websites, mail, ...) when the value changes. For a client with a
master template, the fields the template sets can not be changed.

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
	$reseller_id = 0;
	$params = array(
		'contact_name' => 'Smith',
		'telephone' => '+49 30 7654321'
	);

	$affected_rows = $client->client_update($session_id, $client_id, $reseller_id, $params);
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
$reseller_id = 0;
$params = array(
	'contact_name' => 'Smith',
	'telephone' => '+49 30 7654321'
);

$affected_rows = remote_call('client_update', array('session_id' => $session_id, 'client_id' => $client_id, 'reseller_id' => $reseller_id, 'params' => $params));
echo "Changed records: $affected_rows\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
