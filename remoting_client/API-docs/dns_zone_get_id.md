# dns_zone_get_id

Returns the ID of a primary DNS zone by its name.

## Parameters

- `session_id`: the session ID returned by login
- `origin`: the zone name, without the trailing dot

## Returns

The ID of the zone; a name that is not found is refused with no_domain_found.

## SOAP example

```php
<?php

require 'soap_config.php';

$client = new SoapClient(null, $soap_options);

try {
	$session_id = $client->login($username, $password);
	echo "Logged in. Session ID: $session_id\n";

	//* Set the function parameters.
	$origin = 'example.com';

	$zone_id = $client->dns_zone_get_id($session_id, $origin);
	echo "Zone ID: $zone_id\n";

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
$origin = 'example.com';

$zone_id = remote_call('dns_zone_get_id', array('session_id' => $session_id, 'origin' => $origin));
echo "Zone ID: $zone_id\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
