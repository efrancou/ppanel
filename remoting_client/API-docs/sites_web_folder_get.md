# sites_web_folder_get

Returns a protected folder of a website.

## Parameters

- `session_id`: the session ID returned by login
- `primary_id`: the ID of the folder; -1 returns all folders, an array of field => value (% as wildcard) works as filter

## Returns

The record as an array (with -1 or a filter: an array of records).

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

	$folder = $client->sites_web_folder_get($session_id, $primary_id);
	print_r($folder);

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

$folder = remote_call('sites_web_folder_get', array('session_id' => $session_id, 'primary_id' => $primary_id));
print_r($folder);

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
