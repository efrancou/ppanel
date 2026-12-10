# mail_user_update

Changes a mailbox.

## Parameters

- `session_id`: the session ID returned by login
- `client_id`: not used, the record keeps the owner of its mail domain (remote API v1: a client ID > 0 becomes the owner)
- `primary_id`: the ID of the mailbox
- `params`: the fields to change (fields that are not sent keep their value)

## Returns

The number of changed records (0 when nothing changed).

## Notes

A new password is sent in plain text and hashed by ISPConfig. maildir_format can not be changed (remote
API v1: a sent value is stored).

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
		'name' => 'Info Example',
		'quota' => 2147483648 // bytes, 0: unlimited
	);

	$affected_rows = $client->mail_user_update($session_id, $client_id, $primary_id, $params);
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
	'name' => 'Info Example',
	'quota' => 2147483648 // bytes, 0: unlimited
);

$affected_rows = remote_call('mail_user_update', array('session_id' => $session_id, 'client_id' => $client_id, 'primary_id' => $primary_id, 'params' => $params));
echo "Changed records: $affected_rows\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
