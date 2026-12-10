# mail_aliasdomain_add

Adds an alias domain: the mail to the addresses of the source domain is delivered to the same addresses of the
destination domain.

## Parameters

- `session_id`: the session ID returned by login
- `client_id`: the ID of the client that owns the record (0: the admin)
- `params`: the fields of the alias domain (see the example; fields that are not sent get the default of the panel form)

## Returns

The ID of the new alias domain.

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
		'server_id' => 1, // the server of the destination mail domain
		'source' => '@example.net', // the alias domain, '@' and the domain name
		'destination' => '@example.com', // the mail domain, '@' and the domain name
		'type' => 'aliasdomain', // always 'aliasdomain'
		'active' => 'y'
	);

	$forwarding_id = $client->mail_aliasdomain_add($session_id, $client_id, $params);
	echo "Alias domain ID: $forwarding_id\n";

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
	'server_id' => 1, // the server of the destination mail domain
	'source' => '@example.net', // the alias domain, '@' and the domain name
	'destination' => '@example.com', // the mail domain, '@' and the domain name
	'type' => 'aliasdomain', // always 'aliasdomain'
	'active' => 'y'
);

$forwarding_id = remote_call('mail_aliasdomain_add', array('session_id' => $session_id, 'client_id' => $client_id, 'params' => $params));
echo "Alias domain ID: $forwarding_id\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
