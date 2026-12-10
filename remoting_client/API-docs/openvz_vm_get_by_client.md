# openvz_vm_get_by_client

Lists the virtual servers of a client.

## Parameters

- `session_id`: the session ID returned by login
- `client_id`: the ID of the client

## Returns

An array of virtual server records.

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
	$client_id = 1;

	$vms = $client->openvz_vm_get_by_client($session_id, $client_id);
	print_r($vms);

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

$vms = remote_call('openvz_vm_get_by_client', array('session_id' => $session_id, 'client_id' => $client_id));
print_r($vms);

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
