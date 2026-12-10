# mail_forward_add

Adds an email forward: the mail to the source address is sent on to one or more addresses.

## Parameters

- `session_id`: the session ID returned by login
- `client_id`: the ID of a client (0: the admin); the record gets the owner of its mail domain
- `params`: the fields of the forward (see the example; fields that are not sent get the default of the panel form)

## Returns

The ID of the new forward.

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
		'source' => 'contact@example.com',
		'destination' => 'someone@example.net', // one or more addresses, separated by commas
		'type' => 'forward', // always 'forward'
		'allow_send_as' => 'n', // the destination mailboxes may send with the source address
		'greylisting' => 'n',
		'active' => 'y'
	);

	$forwarding_id = $client->mail_forward_add($session_id, $client_id, $params);
	echo "Forward ID: $forwarding_id\n";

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
	'source' => 'contact@example.com',
	'destination' => 'someone@example.net', // one or more addresses, separated by commas
	'type' => 'forward', // always 'forward'
	'allow_send_as' => 'n', // the destination mailboxes may send with the source address
	'greylisting' => 'n',
	'active' => 'y'
);

$forwarding_id = remote_call('mail_forward_add', array('session_id' => $session_id, 'client_id' => $client_id, 'params' => $params));
echo "Forward ID: $forwarding_id\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
