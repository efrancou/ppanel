# sites_database_user_add

Adds a database user.

## Parameters

- `session_id`: the session ID returned by login
- `client_id`: the ID of the client that owns the user (use the client of the website whose databases the user gets)
- `params`: the fields of the user: - server_id: 0 (the user is created on all database servers, as in the panel) or a database server - database_user: 2 to 64 letters, digits and '_' (the API does not add the prefix of the panel) - database_password: the password in plain text

## Returns

The ID of the new database user.

## Notes

the user gets access to the databases that use it (see sites_database_add).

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
	$params = array(
		'server_id' => 0, // 0: all database servers
		'database_user' => 'exampledbuser',
		'database_password' => 'Example-Pass-123'
	);

	$database_user_id = $client->sites_database_user_add($session_id, $client_id, $params);
	echo "Database user ID: $database_user_id\n";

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
$params = array(
	'server_id' => 0, // 0: all database servers
	'database_user' => 'exampledbuser',
	'database_password' => 'Example-Pass-123'
);

$database_user_id = remote_call('sites_database_user_add', array('session_id' => $session_id, 'client_id' => $client_id, 'params' => $params));
echo "Database user ID: $database_user_id\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
