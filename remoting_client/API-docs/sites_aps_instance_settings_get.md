# sites_aps_instance_settings_get

Returns the settings an APS instance was installed with.

## Parameters

- `session_id`: the session ID returned by login
- `primary_id`: the ID of the APS instance

## Returns

An array of setting records (name, value), for example main_domain and main_location.

## Notes

needs the remote permission of sites_aps_instance_get.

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

	$instance_settings = $client->sites_aps_instance_settings_get($session_id, $primary_id);
	print_r($instance_settings);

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

$instance_settings = remote_call('sites_aps_instance_settings_get', array('session_id' => $session_id, 'primary_id' => $primary_id));
print_r($instance_settings);

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
