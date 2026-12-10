# get_function_list

Lists the functions of the remote API.

## Parameters

- `session_id`: the session ID returned by login

## Returns

An array with the names of all functions of the remote API (not only the ones the remote user may
call).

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

	$functions = $client->get_function_list($session_id);
	print_r($functions);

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

$functions = remote_call('get_function_list', array('session_id' => $session_id));
print_r($functions);

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
