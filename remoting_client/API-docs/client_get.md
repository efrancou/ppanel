# client_get

Reads a client record.

## Parameters

- `session_id`: the session ID returned by login
- `client_id`: the ID of the client. Pass -1 as client_id to get all records, or an array of field => value as filter (a value with % is compared with LIKE; #OFFSET# and #LIMIT# page the result).

## Returns

The client record as array (a list of records for -1 or a filter). Password fields are left out.
template_additional lists the assigned additional templates as "<assigned ID>:<template ID>" separated by
"/".

## SOAP example

```php
<?php

require 'soap_config.php';

$client = new SoapClient(null, $soap_options);

try {
	$session_id = $client->login($username, $password);
	echo "Logged in. Session ID: $session_id\n";

	//* Set the function parameters.
	$client_id = 1;

	$client_record = $client->client_get($session_id, $client_id);
	print_r($client_record);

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
$client_id = 1;

$client_record = remote_call('client_get', array('session_id' => $session_id, 'client_id' => $client_id));
print_r($client_record);

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
