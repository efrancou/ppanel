# openvz_ostemplate_update

Changes an OS template for virtual servers.

## Parameters

- `session_id`: the session ID returned by login
- `client_id`: the ID of the client the record belongs to (0: the admin)
- `ostemplate_id`: the ID of the OS template
- `params`: the fields to change, see openvz_ostemplate_add (fields that are not sent keep their value)

## Returns

The number of changed records.

## Notes

Needs the remote permission "OpenVZ VM functions".

## SOAP example

```php
<?php

require 'soap_config.php';

$client = new SoapClient(null, $soap_options);

try {
	$session_id = $client->login($username, $password);
	echo "Logged in. Session ID: $session_id\n";

	//* Set the function parameters.
	$client_id = 0;
	$ostemplate_id = 1;
	$params = array(
		'description' => 'Debian 12 minimal'
	);

	$affected_rows = $client->openvz_ostemplate_update($session_id, $client_id, $ostemplate_id, $params);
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
$client_id = 0;
$ostemplate_id = 1;
$params = array(
	'description' => 'Debian 12 minimal'
);

$affected_rows = remote_call('openvz_ostemplate_update', array('session_id' => $session_id, 'client_id' => $client_id, 'ostemplate_id' => $ostemplate_id, 'params' => $params));
echo "Changed records: $affected_rows\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
