# sites_aps_get_package_details

Returns the details of an APS package from its metadata.

## Parameters

- `session_id`: the session ID returned by login
- `primary_id`: the ID of the package (see sites_aps_available_packages_list)

## Returns

An array with the package record and its details (Summary, Description, Icon, Screenshots,
  requirements, ...); 'License content' is base64 encoded.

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

	$package_details = $client->sites_aps_get_package_details($session_id, $primary_id);
	print_r($package_details);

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

$package_details = remote_call('sites_aps_get_package_details', array('session_id' => $session_id, 'primary_id' => $primary_id));
print_r($package_details);

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
