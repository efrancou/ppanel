# system_config_set

Sets a value of the system configuration of the panel (System > Interface > Main Config).

## Parameters

- `session_id`: the session ID returned by login
- `section`: the section, e.g. 'sites', 'mail', 'dns', 'domains', 'misc' (letters, digits and _)
- `key`: the name of the setting within the section (letters, digits and _), see system_config_get
- `value`: the new value; values of fields of the Main Config form are checked as in the panel

## Returns

True.

## Notes

Needs the remote permission "Server functions". Refused with permission_denied when
admin_allow_system_config in security_settings.ini is 'no'.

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
	$value = 'y'; // 'y' or 'n'

	$changed = $client->system_config_set($session_id, $section, $key, $value);
	echo 'Changed: ' . ($changed ? 'yes' : 'no') . "\n";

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
$value = 'y'; // 'y' or 'n'

$changed = remote_call('system_config_set', array('session_id' => $session_id, 'section' => $section, 'key' => $key, 'value' => $value));
echo 'Changed: ' . ($changed ? 'yes' : 'no') . "\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
