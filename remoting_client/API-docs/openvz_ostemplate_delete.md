# openvz_ostemplate_delete

Deletes an OS template for virtual servers.

## Parameters

- `session_id`: the session ID returned by login
- `ostemplate_id`: the ID of the OS template

## Returns

The number of deleted records.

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
	$ostemplate_id = 1;

	$affected_rows = $client->openvz_ostemplate_delete($session_id, $ostemplate_id);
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
$ostemplate_id = 1;

$affected_rows = remote_call('openvz_ostemplate_delete', array('session_id' => $session_id, 'ostemplate_id' => $ostemplate_id));
echo "Deleted records: $affected_rows\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
