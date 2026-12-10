# server_get_all

Lists all servers.

## Parameters

- `session_id`: the session ID returned by login

## Returns

An array of servers with server_id and server_name.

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

	$servers = $client->server_get_all($session_id);
	print_r($servers);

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

$servers = remote_call('server_get_all', array('session_id' => $session_id));
print_r($servers);

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
