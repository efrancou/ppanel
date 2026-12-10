# system_config_get

Reads the system configuration of the panel (System > Interface > Main Config).

## Parameters

- `session_id`: the session ID returned by login
- `section`: the section, e.g. 'sites', 'mail', 'dns', 'domains', 'misc'
- `key`: the name of the setting within the section (optional, default null: the whole section)

## Returns

The value of the setting, or the section as array key => value; false when it does not exist.

## Notes

Needs the remote permission "Server functions".

## SOAP example

```php
<?php

require 'soap_config.php';

$client = new SoapClient(null, $soap_options);

try {
	$session_id = $client->login($username, $password);
	echo "Logged in. Session ID: $session_id\n";

	//* Set the function parameters.
	$section = 'misc';
	$key = 'use_loadindicator';

	$config_value = $client->system_config_get($session_id, $section, $key);
	print_r($config_value);
	echo "\n";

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
$section = 'misc';
$key = 'use_loadindicator';

$config_value = remote_call('system_config_get', array('session_id' => $session_id, 'section' => $section, 'key' => $key));
print_r($config_value);
echo "\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
