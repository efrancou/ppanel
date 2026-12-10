# client_get_emailcontact

Reads the contact data of a client for sending an email.

## Parameters

- `session_id`: the session ID returned by login
- `client_id`: the ID of the client

## Returns

An array with company_name, contact_name, gender, email and language of the client.

## Notes

Fails with no_client_found when there is no client with this ID.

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

	$contact = $client->client_get_emailcontact($session_id, $client_id);
	print_r($contact);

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

$contact = remote_call('client_get_emailcontact', array('session_id' => $session_id, 'client_id' => $client_id));
print_r($contact);

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
