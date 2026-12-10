# mail_user_add

Adds a mailbox.

## Parameters

- `session_id`: the session ID returned by login
- `client_id`: the ID of a client (0: the admin); the record gets the owner of its mail domain
- `params`: the fields of the mailbox (see the example; fields that are not sent get the default of the panel form)

## Returns

The ID of the new mailbox.

## Notes

maildir, homedir and maildir_format are taken from the mail settings of the server when they are not sent.
uid and gid are set by the server.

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
		'server_id' => 1, // the server of the mail domain
		'email' => 'info@example.com', // the address, its domain must be a mail domain (not an alias domain)
		'login' => 'info@example.com', // the login name for IMAP, POP3 and SMTP
		'password' => 'Example-Pass-123',
		'name' => 'Info',
		'quota' => 1073741824, // bytes, 0: unlimited
		'cc' => '', // empty or addresses that get a copy, separated by commas
		'forward_in_lda' => 'n',
		'sender_cc' => '', // empty or an address that gets a copy of the sent mail
		'postfix' => 'y', // 'n': the mailbox receives no mail
		'greylisting' => 'n',
		'disablesmtp' => 'n',
		'disabledeliver' => 'n',
		'disableimap' => 'n',
		'disablepop3' => 'n',
		'autoresponder' => 'n',
		'autoresponder_subject' => 'Out of office reply',
		'autoresponder_text' => '',
		'move_junk' => 'y', // move spam to the Junk folder: 'y', 'a' (after the custom filters) or 'n'
		'purge_trash_days' => 0, // 0: never
		'purge_junk_days' => 0, // 0: never
		'backup_interval' => 'none', // 'none', 'daily', 'weekly' or 'monthly'
		'backup_copies' => 1 // 1 to 10, 15, 20 or 30
	);

	$mailuser_id = $client->mail_user_add($session_id, $client_id, $params);
	echo "Mailbox ID: $mailuser_id\n";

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
	'server_id' => 1, // the server of the mail domain
	'email' => 'info@example.com', // the address, its domain must be a mail domain (not an alias domain)
	'login' => 'info@example.com', // the login name for IMAP, POP3 and SMTP
	'password' => 'Example-Pass-123',
	'name' => 'Info',
	'quota' => 1073741824, // bytes, 0: unlimited
	'cc' => '', // empty or addresses that get a copy, separated by commas
	'forward_in_lda' => 'n',
	'sender_cc' => '', // empty or an address that gets a copy of the sent mail
	'postfix' => 'y', // 'n': the mailbox receives no mail
	'greylisting' => 'n',
	'disablesmtp' => 'n',
	'disabledeliver' => 'n',
	'disableimap' => 'n',
	'disablepop3' => 'n',
	'autoresponder' => 'n',
	'autoresponder_subject' => 'Out of office reply',
	'autoresponder_text' => '',
	'move_junk' => 'y', // move spam to the Junk folder: 'y', 'a' (after the custom filters) or 'n'
	'purge_trash_days' => 0, // 0: never
	'purge_junk_days' => 0, // 0: never
	'backup_interval' => 'none', // 'none', 'daily', 'weekly' or 'monthly'
	'backup_copies' => 1 // 1 to 10, 15, 20 or 30
);

$mailuser_id = remote_call('mail_user_add', array('session_id' => $session_id, 'client_id' => $client_id, 'params' => $params));
echo "Mailbox ID: $mailuser_id\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
