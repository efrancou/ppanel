# config_value_add

Adds an entry to the key/value store of ISPConfig (table sys_config), e.g. to keep settings of another
application.

## Parameters

- `session_id`: the session ID returned by login
- `group`: the group of the entry
- `name`: the name of the entry within the group
- `value`: the value (not empty)

## Returns

True.

## Notes

Fails with record_unique_error when the group already has an entry with this name (use
config_value_update or config_value_replace) and with field_empty_error for an empty parameter. The groups
'db' and 'interface' are used by ISPConfig itself.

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
	$value = '2026-01-01 12:00:00';

	$added = $client->config_value_add($session_id, $group, $name, $value);
	echo 'Added: ' . ($added ? 'yes' : 'no') . "\n";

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
$value = '2026-01-01 12:00:00';

$added = remote_call('config_value_add', array('session_id' => $session_id, 'group' => $group, 'name' => $name, 'value' => $value));
echo 'Added: ' . ($added ? 'yes' : 'no') . "\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
