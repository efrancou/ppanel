# dns_txt_update

Changes a TXT record (free text, e.g. a site verification).

## Parameters

- `session_id`: the session ID returned by login
- `client_id`: not used, the record keeps the owner of its zone
- `primary_id`: the ID of the TXT record
- `params`: the fields that change (fields that are not sent keep their value)
- `update_serial`: true increases the serial of the zone (optional, default false)

## Returns

The number of changed records (0 or 1).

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
	$client_id = 1;
	$primary_id = 1;
	$params = array(
		'data' => 'site-verification=def456'
	);
	$update_serial = true;

	$affected_rows = $client->dns_txt_update($session_id, $client_id, $primary_id, $params, $update_serial);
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
	'data' => 'site-verification=def456'
);
$update_serial = true;

$affected_rows = remote_call('dns_txt_update', array('session_id' => $session_id, 'client_id' => $client_id, 'primary_id' => $primary_id, 'params' => $params, 'update_serial' => $update_serial));
echo "Changed records: $affected_rows\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
