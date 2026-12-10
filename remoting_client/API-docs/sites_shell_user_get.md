# sites_shell_user_get

Returns a shell user.

## Parameters

- `session_id`: the session ID returned by login
- `primary_id`: the ID of the shell user

## Returns

The shell user record as an array (without the password).

## Notes

-1 as primary_id returns all records, an array of field => value (for example
  array('parent_domain_id' => 1)) returns the matching records ('%' in a value matches like SQL LIKE).

## SOAP example

```php
<?php

require 'soap_config.php';

$client = new SoapClient(null, $soap_options);

try {
	$session_id = $client->login($username, $password);
	echo "Logged in. Session ID: $session_id\n";

	//* Set the function parameters.
	$primary_id = 1;

	$shell_user = $client->sites_shell_user_get($session_id, $primary_id);
	print_r($shell_user);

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
$primary_id = 1;

$shell_user = remote_call('sites_shell_user_get', array('session_id' => $session_id, 'primary_id' => $primary_id));
print_r($shell_user);

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
