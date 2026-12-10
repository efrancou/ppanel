# sites_aps_available_packages_list

Returns the APS packages that can be installed.

## Parameters

- `session_id`: the session ID returned by login
- `params`: 'all_packages' => true also returns the locked packages (optional, default: only the enabled packages)

## Returns

An array of package records (id, name, version, release, category, package_status, ...).

## SOAP example

```php
<?php

require 'soap_config.php';

$client = new SoapClient(null, $soap_options);

try {
	$session_id = $client->login($username, $password);
	echo "Logged in. Session ID: $session_id\n";

	//* Set the function parameters.
	$params = array(
		'all_packages' => false
	);

	$packages = $client->sites_aps_available_packages_list($session_id, $params);
	print_r($packages);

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
$params = array(
	'all_packages' => false
);

$packages = remote_call('sites_aps_available_packages_list', array('session_id' => $session_id, 'params' => $params));
print_r($packages);

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
