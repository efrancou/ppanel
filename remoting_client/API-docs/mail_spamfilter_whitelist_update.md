# mail_spamfilter_whitelist_update

Changes a spamfilter whitelist entry.

## Parameters

- `session_id`: the session ID returned by login
- `client_id`: the ID of the client that becomes the owner of the record (0: the owner stays)
- `primary_id`: the ID of the entry
- `params`: the fields to change (fields that are not sent keep their value)

## Returns

The number of changed records (0 when nothing changed).

## Notes

An entry of the blacklist is refused (invalid_id).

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
	$primary_id = 1;
	$params = array(
		'priority' => 7 // 1 (lowest) to 10 (highest)
	);

	$affected_rows = $client->mail_spamfilter_whitelist_update($session_id, $client_id, $primary_id, $params);
	echo "Changed records: $affected_rows\n";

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
$primary_id = 1;
$params = array(
	'priority' => 7 // 1 (lowest) to 10 (highest)
);

$affected_rows = remote_call('mail_spamfilter_whitelist_update', array('session_id' => $session_id, 'client_id' => $client_id, 'primary_id' => $primary_id, 'params' => $params));
echo "Changed records: $affected_rows\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
