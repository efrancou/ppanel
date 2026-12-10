# client_login_get

Checks the login data of a panel user, e.g. for the login form of another application. A user name with @ is
checked as the email address and password of a client.

## Parameters

- `session_id`: the session ID returned by login
- `username`: the user name of the panel login, or the email address of a client
- `password`: the password (plain text)
- `remote_ip`: the IP address of the person who logs in; failed logins are limited per address and per user name (optional, default '')

## Returns

An array with username, type ('admin' or 'user'), client_id, language and country, or false for a
wrong email address or password.

## Notes

Needs the remote permission "Client functions" (client_get). A wrong user name or password fails with
login_failed, too many failed attempts (more than 6 within 1 minute from remote_ip, more than 10 within 5
minutes for the user name) with error_user_too_many_logins. Deactivated panel users are refused.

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
	$password = 'Example-Pass-123';
	$remote_ip = '192.0.2.1';

	$user = $client->client_login_get($session_id, $username, $password, $remote_ip);
	print_r($user);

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
$password = 'Example-Pass-123';
$remote_ip = '192.0.2.1';

$user = remote_call('client_login_get', array('session_id' => $session_id, 'username' => $username, 'password' => $password, 'remote_ip' => $remote_ip));
print_r($user);

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
