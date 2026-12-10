# sites_aps_instance_get

Returns an installed APS package (APS instance).

## Parameters

- `session_id`: the session ID returned by login
- `primary_id`: the ID of the APS instance

## Returns

The instance record as an array (server_id, customer_id, package_id, instance_status, ...);
  instance_status 0: pending, 1: installing, 2: error, 3: installed, 4: removing.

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

	$instance = $client->sites_aps_instance_get($session_id, $primary_id);
	print_r($instance);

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

$instance = remote_call('sites_aps_instance_get', array('session_id' => $session_id, 'primary_id' => $primary_id));
print_r($instance);

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
