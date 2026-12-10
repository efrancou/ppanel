# openvz_vm_update

Changes a virtual server. The OpenVZ config is written again; a new template_id copies the values of that VM
template to the virtual server.

## Parameters

- `session_id`: the session ID returned by login
- `client_id`: the ID of the client the virtual server belongs to (0: the admin)
- `vm_id`: the ID of the virtual server
- `params`: the fields to change, see openvz_vm_add (fields that are not sent keep their value). additional_ip: an array of additional OpenVZ IP addresses of the virtual server.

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
	$client_id = 1;
	$vm_id = 1;
	$params = array(
		'description' => 'Web server',
		'bootorder' => 2
	);

	$affected_rows = $client->openvz_vm_update($session_id, $client_id, $vm_id, $params);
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
$vm_id = 1;
$params = array(
	'description' => 'Web server',
	'bootorder' => 2
);

$affected_rows = remote_call('openvz_vm_update', array('session_id' => $session_id, 'client_id' => $client_id, 'vm_id' => $vm_id, 'params' => $params));
echo "Changed records: $affected_rows\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
