# mail_user_filter_add

Adds a filter rule to a mailbox (Sieve).

## Parameters

- `session_id`: the session ID returned by login
- `client_id`: the ID of a client (0: the admin); the record gets the owner of its mail domain
- `params`: the fields of the filter (see the example; fields that are not sent get the default of the panel form)

## Returns

The ID of the new filter.

## Notes

The filter rules are written into the Sieve script of the mailbox.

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
	$params = array(
		'mailuser_id' => 1, // the ID of the mailbox
		'rulename' => 'Example newsletter',
		'source' => 'From', // 'Subject', 'From', 'To', 'List-Id', 'Header' or 'Size'
		'op' => 'contains', // 'contains', 'is', 'begins', 'ends', 'regex', 'localpart' or 'domain'
		'searchterm' => 'newsletter@example.net',
		'action' => 'move', // 'move', 'delete', 'keep' or 'reject'
		'target' => 'Junk', // the folder for 'move', a relative folder name like 'Junk' or 'Archive/2026'
		'active' => 'y'
	);

	$filter_id = $client->mail_user_filter_add($session_id, $client_id, $params);
	echo "Filter ID: $filter_id\n";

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
$params = array(
	'mailuser_id' => 1, // the ID of the mailbox
	'rulename' => 'Example newsletter',
	'source' => 'From', // 'Subject', 'From', 'To', 'List-Id', 'Header' or 'Size'
	'op' => 'contains', // 'contains', 'is', 'begins', 'ends', 'regex', 'localpart' or 'domain'
	'searchterm' => 'newsletter@example.net',
	'action' => 'move', // 'move', 'delete', 'keep' or 'reject'
	'target' => 'Junk', // the folder for 'move', a relative folder name like 'Junk' or 'Archive/2026'
	'active' => 'y'
);

$filter_id = remote_call('mail_user_filter_add', array('session_id' => $session_id, 'client_id' => $client_id, 'params' => $params));
echo "Filter ID: $filter_id\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
