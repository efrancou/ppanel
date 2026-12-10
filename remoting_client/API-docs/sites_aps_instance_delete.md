# sites_aps_instance_delete

Removes an installed APS package (APS instance) from its website.

## Parameters

- `session_id`: the session ID returned by login
- `primary_id`: the ID of the APS instance
- `params`: 'keep_database' => true keeps the database of the instance (optional, default: the database and, when no other database uses it, its user are deleted)

## Returns

True.

## Notes

the instance gets the status 4 (removing), the server then uninstalls the package.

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
	$params = array(
		'keep_database' => false
	);

	$result = $client->sites_aps_instance_delete($session_id, $primary_id, $params);
	echo 'Result: ' . var_export($result, true) . "\n";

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
$params = array(
	'keep_database' => false
);

$result = remote_call('sites_aps_instance_delete', array('session_id' => $session_id, 'primary_id' => $primary_id, 'params' => $params));
echo 'Result: ' . var_export($result, true) . "\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
