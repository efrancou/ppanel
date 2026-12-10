# openvz_vm_get

Reads a virtual server.

## Parameters

- `session_id`: the session ID returned by login
- `vm_id`: the ID of the virtual server. Pass -1 as vm_id to get all records, or an array of field => value as filter (a value with % is compared with LIKE; #OFFSET# and #LIMIT# page the result).

## Returns

The virtual server record as array (a list of records for -1 or a filter).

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

	$vm_record = $client->openvz_vm_get($session_id, $vm_id);
	print_r($vm_record);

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

$vm_record = remote_call('openvz_vm_get', array('session_id' => $session_id, 'vm_id' => $vm_id));
print_r($vm_record);

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
