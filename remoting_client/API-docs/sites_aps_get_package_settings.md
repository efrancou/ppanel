# sites_aps_get_package_settings

Returns the settings an installation of an APS package asks for.

## Parameters

- `session_id`: the session ID returned by login
- `primary_id`: the ID of the package

## Returns

An array of settings, each with SettingID (the parameter name for sites_aps_install_package),
  SettingName, SettingType, SettingDefaultValue, SettingChoices (enum settings), ...

## Notes

needs the remote permission of sites_aps_get_package_details.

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

	$package_settings = $client->sites_aps_get_package_settings($session_id, $primary_id);
	print_r($package_settings);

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

$package_settings = remote_call('sites_aps_get_package_settings', array('session_id' => $session_id, 'primary_id' => $primary_id));
print_r($package_settings);

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
