# sites_shell_user_update

Changes a shell user, for example its SSH keys.

## Parameters

- `session_id`: the session ID returned by login
- `client_id`: the ID of the client that owns the shell user
- `primary_id`: the ID of the shell user
- `params`: the fields to change (see sites_shell_user_add); fields that are not sent keep their value

## Returns

The number of changed records (1, or 0 when nothing changed).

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
	$primary_id = 1;
	$params = array(
		'ssh_rsa' => 'ssh-ed25519 AAAAC3NzaC1lZDI1NTE5AAAAIE4iVyqrSD9VVmmAZtwMENKquqx0WyLWHl2qQZOCSURK info@example.com' // public keys, one per line
	);

	$affected_rows = $client->sites_shell_user_update($session_id, $client_id, $primary_id, $params);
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
$primary_id = 1;
$params = array(
	'ssh_rsa' => 'ssh-ed25519 AAAAC3NzaC1lZDI1NTE5AAAAIE4iVyqrSD9VVmmAZtwMENKquqx0WyLWHl2qQZOCSURK info@example.com' // public keys, one per line
);

$affected_rows = remote_call('sites_shell_user_update', array('session_id' => $session_id, 'client_id' => $client_id, 'primary_id' => $primary_id, 'params' => $params));
echo "Changed records: $affected_rows\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
