# client_get_by_username

Reads the panel user (sys_user) with a user name, e.g. the login of a client.

## Parameters

- `session_id`: the session ID returned by login
- `username`: the user name of the panel login

## Returns

The panel user record as array: userid, username, typ, client_id, default_group, groups, language,
active, ... (the password is left out).

## Notes

The client ID of the user is in client_id. Fails with no_client_found when there is no user with this
name.

## SOAP example

```php
<?php

require 'soap_config.php';

$client = new SoapClient(null, $soap_options);

try {
	$session_id = $client->login($username, $password);
	echo "Logged in. Session ID: $session_id\n";

	//* Set the function parameters.
	$username = 'exampleclient';

	$user_record = $client->client_get_by_username($session_id, $username);
	print_r($user_record);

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
$username = 'exampleclient';

$user_record = remote_call('client_get_by_username', array('session_id' => $session_id, 'username' => $username));
print_r($user_record);

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
