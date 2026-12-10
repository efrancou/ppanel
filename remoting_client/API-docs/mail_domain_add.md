# mail_domain_add

Adds a mail domain.

## Parameters

- `session_id`: the session ID returned by login
- `client_id`: the ID of the client that owns the mail domain (0: the admin)
- `params`: the fields of the mail domain (see the example; fields that are not sent get the default of the panel form)

## Returns

The ID of the new mail domain.

## Notes

dkim_public is the public key of dkim_private and is not sent. The mailboxes, aliases and other records of
the domain are added with their own functions.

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
		'dkim' => 'n', // 'y': sign the outgoing mail with DKIM, needs 'dkim_private' (a PEM private key)
		'dkim_selector' => 'default',
		'relay_host' => '', // empty or next hops like '[mail.example.net]:587'
		'relay_user' => '',
		'relay_pass' => '',
		'local_delivery' => 'y', // 'n': the mail of the domain is not delivered to local mailboxes
		'active' => 'y'
	);

	$domain_id = $client->mail_domain_add($session_id, $client_id, $params);
	echo "Mail domain ID: $domain_id\n";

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
	'dkim' => 'n', // 'y': sign the outgoing mail with DKIM, needs 'dkim_private' (a PEM private key)
	'dkim_selector' => 'default',
	'relay_host' => '', // empty or next hops like '[mail.example.net]:587'
	'relay_user' => '',
	'relay_pass' => '',
	'local_delivery' => 'y', // 'n': the mail of the domain is not delivered to local mailboxes
	'active' => 'y'
);

$domain_id = remote_call('mail_domain_add', array('session_id' => $session_id, 'client_id' => $client_id, 'params' => $params));
echo "Mail domain ID: $domain_id\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
