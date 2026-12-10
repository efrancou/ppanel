# client_change_password

Sets a new password for the panel login of a client.

## Parameters

- `session_id`: the session ID returned by login
- `client_id`: the ID of the client
- `new_password`: the new password (plain text, it is stored as hash)

## Returns

True.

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
	$new_password = 'Example-Pass-123';

	$changed = $client->client_change_password($session_id, $client_id, $new_password);
	echo 'Password changed: ' . ($changed ? 'yes' : 'no') . "\n";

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
$new_password = 'Example-Pass-123';

$changed = remote_call('client_change_password', array('session_id' => $session_id, 'client_id' => $client_id, 'new_password' => $new_password));
echo 'Password changed: ' . ($changed ? 'yes' : 'no') . "\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
