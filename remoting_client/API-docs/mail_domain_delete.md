# mail_domain_delete

Deletes a mail domain.

## Parameters

- `session_id`: the session ID returned by login
- `primary_id`: the ID of the mail domain

## Returns

The number of deleted records.

## Notes

Only the mail domain record is deleted. Delete the mailboxes, aliases, forwards, mailing lists, fetchmail
accounts and spamfilter users of the domain with their own functions first.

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

	$affected_rows = $client->mail_domain_delete($session_id, $primary_id);
	echo "Deleted records: $affected_rows\n";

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

$affected_rows = remote_call('mail_domain_delete', array('session_id' => $session_id, 'primary_id' => $primary_id));
echo "Deleted records: $affected_rows\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
