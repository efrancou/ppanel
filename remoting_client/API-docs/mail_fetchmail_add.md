# mail_fetchmail_add

Adds a fetchmail account: the server fetches the mail of an external POP3 or IMAP account into a mailbox.

## Parameters

- `session_id`: the session ID returned by login
- `client_id`: the ID of the client that owns the record (0: the admin)
- `params`: the fields of the fetchmail account (see the example; fields that are not sent get the default of the panel form)

## Returns

The ID of the new fetchmail account.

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
		'server_id' => 1, // the server of the destination mailbox
		'type' => 'imapssl', // 'pop3', 'imap', 'pop3ssl' or 'imapssl'
		'source_server' => 'mail.example.net', // host name or IPv4 address
		'source_username' => 'info@example.net',
		'source_password' => 'Example-Pass-123',
		'source_delete' => 'n', // 'y': delete the fetched mail on the source server
		'source_read_all' => 'y', // 'n': fetch only the unread mail
		'destination' => 'info@example.com', // the address of a mailbox
		'active' => 'y'
	);

	$mailget_id = $client->mail_fetchmail_add($session_id, $client_id, $params);
	echo "Fetchmail ID: $mailget_id\n";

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
	'server_id' => 1, // the server of the destination mailbox
	'type' => 'imapssl', // 'pop3', 'imap', 'pop3ssl' or 'imapssl'
	'source_server' => 'mail.example.net', // host name or IPv4 address
	'source_username' => 'info@example.net',
	'source_password' => 'Example-Pass-123',
	'source_delete' => 'n', // 'y': delete the fetched mail on the source server
	'source_read_all' => 'y', // 'n': fetch only the unread mail
	'destination' => 'info@example.com', // the address of a mailbox
	'active' => 'y'
);

$mailget_id = remote_call('mail_fetchmail_add', array('session_id' => $session_id, 'client_id' => $client_id, 'params' => $params));
echo "Fetchmail ID: $mailget_id\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
