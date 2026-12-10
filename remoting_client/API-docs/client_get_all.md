# client_get_all

Lists the IDs of all clients and resellers.

## Parameters

- `session_id`: the session ID returned by login

## Returns

An array of client IDs (empty when there are no clients).

## SOAP example

```php
<?php

require 'soap_config.php';

$client = new SoapClient(null, $soap_options);

try {
	$session_id = $client->login($username, $password);
	echo "Logged in. Session ID: $session_id\n";

	$client_ids = $client->client_get_all($session_id);
	print_r($client_ids);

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

$client_ids = remote_call('client_get_all', array('session_id' => $session_id));
print_r($client_ids);

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
