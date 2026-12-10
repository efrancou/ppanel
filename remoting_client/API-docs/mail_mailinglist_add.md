# mail_mailinglist_add

Adds a mailing list (Mailman).

## Parameters

- `session_id`: the session ID returned by login
- `client_id`: the ID of the client that owns the record (0: the admin)
- `params`: the fields of the mailing list (see the example; fields that are not sent get the default of the panel form)

## Returns

The ID of the new mailing list.

## Notes

The server creates the list when Mailman is installed on the mail server.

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
		'server_id' => 1, // a mail server that is not a mirror
		'domain' => 'example.com',
		'listname' => 'examplelist', // lower case letters, digits and . - _ +
		'email' => 'info@example.com', // the address of the list administrator
		'password' => 'Example-Pass-123' // the password of the list administrator
	);

	$mailinglist_id = $client->mail_mailinglist_add($session_id, $client_id, $params);
	echo "Mailing list ID: $mailinglist_id\n";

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
	'server_id' => 1, // a mail server that is not a mirror
	'domain' => 'example.com',
	'listname' => 'examplelist', // lower case letters, digits and . - _ +
	'email' => 'info@example.com', // the address of the list administrator
	'password' => 'Example-Pass-123' // the password of the list administrator
);

$mailinglist_id = remote_call('mail_mailinglist_add', array('session_id' => $session_id, 'client_id' => $client_id, 'params' => $params));
echo "Mailing list ID: $mailinglist_id\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
