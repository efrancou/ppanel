# openvz_vm_delete

Deletes a virtual server. Its IP addresses become free.

## Parameters

- `session_id`: the session ID returned by login
- `vm_id`: the ID of the virtual server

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
	$vm_id = 1;

	$affected_rows = $client->openvz_vm_delete($session_id, $vm_id);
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
$vm_id = 1;

$affected_rows = remote_call('openvz_vm_delete', array('session_id' => $session_id, 'vm_id' => $vm_id));
echo "Deleted records: $affected_rows\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
