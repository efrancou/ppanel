# mailquota_get_by_user

Returns the mailboxes of a client with their quota and the used space.

## Parameters

- `session_id`: the session ID returned by login
- `client_id`: the ID of the client

## Returns

An array with one entry per mailbox: the mailbox record plus used, used_raw (bytes, as last reported by
the server), quota_raw (bytes, 0: unlimited) and used_percentage; last_access is a Unix timestamp (0: never).

## Notes

Needs the remote permission "Quota functions". Remote API v1: last_access is a date text and name is
HTML-escaped.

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

	$mail_quota = $client->mailquota_get_by_user($session_id, $client_id);
	print_r($mail_quota);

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

$mail_quota = remote_call('mailquota_get_by_user', array('session_id' => $session_id, 'client_id' => $client_id));
print_r($mail_quota);

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
