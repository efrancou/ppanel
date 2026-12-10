# client_get_id

Reads the client ID of a panel user.

## Parameters

- `session_id`: the session ID returned by login
- `sys_userid`: the ID of the panel user (sys_user.userid, e.g. the sys_userid of a record or the userid returned by client_get_by_username)

## Returns

The client ID (0 for the admin).

## Notes

Fails with no_client_found when there is no user with this ID.

## SOAP example

```php
<?php

require 'soap_config.php';

$client = new SoapClient(null, $soap_options);

try {
	$session_id = $client->login($username, $password);
	echo "Logged in. Session ID: $session_id\n";

	//* Set the function parameters.
	$sys_userid = 1;

	$client_id = $client->client_get_id($session_id, $sys_userid);
	echo "Client ID: $client_id\n";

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
$sys_userid = 1;

$client_id = remote_call('client_get_id', array('session_id' => $session_id, 'sys_userid' => $sys_userid));
echo "Client ID: $client_id\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
