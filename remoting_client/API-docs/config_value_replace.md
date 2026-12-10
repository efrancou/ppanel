# config_value_replace

Sets an entry of the key/value store of ISPConfig (table sys_config): adds it when it does not exist,
otherwise changes its value.

## Parameters

- `session_id`: the session ID returned by login
- `group`: the group of the entry
- `name`: the name of the entry within the group
- `value`: the value (not empty)

## Returns

True.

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
	$value = '2026-01-02 12:00:00';

	$replaced = $client->config_value_replace($session_id, $group, $name, $value);
	echo 'Set: ' . ($replaced ? 'yes' : 'no') . "\n";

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
$value = '2026-01-02 12:00:00';

$replaced = remote_call('config_value_replace', array('session_id' => $session_id, 'group' => $group, 'name' => $name, 'value' => $value));
echo 'Set: ' . ($replaced ? 'yes' : 'no') . "\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
