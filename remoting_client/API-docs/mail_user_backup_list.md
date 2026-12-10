# mail_user_backup_list

Returns the backups of the mailboxes.

## Parameters

- `session_id`: the session ID returned by login
- `primary_id`: the ID of a mail domain: only the backups of its mailboxes (optional, default null: all backups)

## Returns

An array of backup records (backup_id, server_id, parent_domain_id: the mail domain, mailuser_id,
backup_mode, tstamp, filename, filesize).

## Notes

Needs the remote permission "Mail Backup functions". Backups are made by the server for mailboxes with a
backup_interval.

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

	$backups = $client->mail_user_backup_list($session_id, $primary_id);
	print_r($backups);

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

$backups = remote_call('mail_user_backup_list', array('session_id' => $session_id, 'primary_id' => $primary_id));
print_r($backups);

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
