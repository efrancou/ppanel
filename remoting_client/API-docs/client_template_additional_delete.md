# client_template_additional_delete

Removes an assigned additional client template from a client. The limits of the client are recalculated from
its templates.

## Parameters

- `session_id`: the session ID returned by login
- `client_id`: the ID of the client
- `assigned_template_id`: the ID of the assignment, as returned by client_template_additional_add (assigned_template_id of client_template_additional_get, the number before the colon in the template_additional of the client)

## Returns

The number of removed assignments.

## Notes

Needs the remote permission "Client functions" (client_update). Fails with invalid_template_id when
the client has no such assignment. With $conf['remote_api_version'] = 1 the template ID is expected instead
of the assignment ID.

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
	$assigned_template_id = 1;

	$affected_rows = $client->client_template_additional_delete($session_id, $client_id, $assigned_template_id);
	echo "Removed assignments: $affected_rows\n";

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
$assigned_template_id = 1;

$affected_rows = remote_call('client_template_additional_delete', array('session_id' => $session_id, 'client_id' => $client_id, 'assigned_template_id' => $assigned_template_id));
echo "Removed assignments: $affected_rows\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
