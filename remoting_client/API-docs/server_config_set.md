# server_config_set

Sets a value of the configuration of a server (System > Server Config).

## Parameters

- `session_id`: the session ID returned by login
- `server_id`: the ID of the server
- `section`: the section of the configuration, e.g. 'server', 'mail', 'web', 'dns', 'fastcgi', 'jailkit', 'cron' (letters, digits and _)
- `key`: the name of the setting within the section (letters, digits and _), see server_get
- `value`: the new value; values of fields of the Server Config form are checked as in the panel

## Returns

True.

## Notes

Needs the remote permission "Server functions". Refused with permission_denied when
admin_allow_server_config in security_settings.ini is 'no'. The server applies the change with the next
server.sh run.

## SOAP example

```php
<?php

require 'soap_config.php';

$client = new SoapClient(null, $soap_options);

try {
	$session_id = $client->login($username, $password);
	echo "Logged in. Session ID: $session_id\n";

	//* Set the function parameters.
	$server_id = 1;
	$section = 'server';
	$key = 'monitor_system_updates';
	$value = 'y'; // 'y' or 'n'

	$changed = $client->server_config_set($session_id, $server_id, $section, $key, $value);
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
$server_id = 1;
$section = 'server';
$key = 'monitor_system_updates';
$value = 'y'; // 'y' or 'n'

$changed = remote_call('server_config_set', array('session_id' => $session_id, 'server_id' => $server_id, 'section' => $section, 'key' => $key, 'value' => $value));
echo 'Changed: ' . ($changed ? 'yes' : 'no') . "\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
