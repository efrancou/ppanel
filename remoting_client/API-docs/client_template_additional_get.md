# client_template_additional_get

Lists the additional client templates assigned to a client.

## Parameters

- `session_id`: the session ID returned by login
- `client_id`: the ID of the client

## Returns

An array of assignments with assigned_template_id, client_id and client_template_id.

## Notes

Needs the remote permission "Client functions" (client_get).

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

	$templates = $client->client_template_additional_get($session_id, $client_id);
	print_r($templates);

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

$templates = remote_call('client_template_additional_get', array('session_id' => $session_id, 'client_id' => $client_id));
print_r($templates);

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
