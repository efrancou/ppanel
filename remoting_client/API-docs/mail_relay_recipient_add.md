# mail_relay_recipient_add

Adds a relay recipient: an address or domain the server accepts mail for and relays.

## Parameters

- `session_id`: the session ID returned by login
- `client_id`: the ID of the client that owns the record (0: the admin)
- `params`: the fields of the relay recipient (see the example; fields that are not sent get the default of the panel form)

## Returns

The ID of the new relay recipient.

## Notes

Needs the remote permission "Mail relay functions".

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
		'source' => 'info@example.com', // an address or '@' and a domain
		'access' => 'OK', // always 'OK'
		'active' => 'y'
	);

	$relay_recipient_id = $client->mail_relay_recipient_add($session_id, $client_id, $params);
	echo "Relay recipient ID: $relay_recipient_id\n";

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
	'source' => 'info@example.com', // an address or '@' and a domain
	'access' => 'OK', // always 'OK'
	'active' => 'y'
);

$relay_recipient_id = remote_call('mail_relay_recipient_add', array('session_id' => $session_id, 'client_id' => $client_id, 'params' => $params));
echo "Relay recipient ID: $relay_recipient_id\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
