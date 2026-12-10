# config_value_get

Reads an entry of the key/value store of ISPConfig (table sys_config).

## Parameters

- `session_id`: the session ID returned by login
- `group`: the group of the entry
- `name`: the name of the entry within the group

## Returns

An array with group, name and value, or nothing (null) when there is no such entry.

## SOAP example

```php
<?php

require 'soap_config.php';

$client = new SoapClient(null, $soap_options);

try {
	$session_id = $client->login($username, $password);
	echo "Logged in. Session ID: $session_id\n";

	//* Set the function parameters.
	$group = 'example';
	$name = 'last_sync';

	$config_value = $client->config_value_get($session_id, $group, $name);
	print_r($config_value);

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
$group = 'example';
$name = 'last_sync';

$config_value = remote_call('config_value_get', array('session_id' => $session_id, 'group' => $group, 'name' => $name));
print_r($config_value);

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
