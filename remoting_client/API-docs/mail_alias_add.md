# mail_alias_add

Adds an email alias: the mail to the source address is delivered to a mailbox.

## Parameters

- `session_id`: the session ID returned by login
- `client_id`: the ID of a client (0: the admin); the record gets the owner of its mail domain
- `params`: the fields of the alias (see the example; fields that are not sent get the default of the panel form)

## Returns

The ID of the new alias.

## Notes

For destinations outside the mailboxes use mail_forward_add.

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
		'source' => 'sales@example.com', // the alias address, no mailbox may have it
		'destination' => 'info@example.com', // the address of a mailbox
		'type' => 'alias', // always 'alias'
		'allow_send_as' => 'y', // the mailbox may send with the alias address
		'greylisting' => 'n',
		'active' => 'y'
	);

	$forwarding_id = $client->mail_alias_add($session_id, $client_id, $params);
	echo "Alias ID: $forwarding_id\n";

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
	'source' => 'sales@example.com', // the alias address, no mailbox may have it
	'destination' => 'info@example.com', // the address of a mailbox
	'type' => 'alias', // always 'alias'
	'allow_send_as' => 'y', // the mailbox may send with the alias address
	'greylisting' => 'n',
	'active' => 'y'
);

$forwarding_id = remote_call('mail_alias_add', array('session_id' => $session_id, 'client_id' => $client_id, 'params' => $params));
echo "Alias ID: $forwarding_id\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
