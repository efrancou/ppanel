# logout

Ends a session of the remote API.

## Parameters

- `session_id`: the session ID returned by login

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

	$logged_out = $client->logout($session_id);
	echo 'Logged out: ' . ($logged_out ? 'yes' : 'no') . "\n";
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

$logged_out = remote_call('logout', array('session_id' => $session_id));
echo 'Logged out: ' . ($logged_out ? 'yes' : 'no') . "\n";
```

[All functions](README.md)
