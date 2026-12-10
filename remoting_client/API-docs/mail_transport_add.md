# mail_transport_add

Adds a mail transport: the mail for a domain or address is delivered to another server.

## Parameters

- `session_id`: the session ID returned by login
- `client_id`: the ID of the client that owns the record (0: the admin)
- `params`: the fields of the transport (see the example; fields that are not sent get the default of the panel form)

## Returns

The ID of the new transport.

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
		'domain' => 'example.org', // a domain or an address; not a mail domain of the same server
		'transport' => 'smtp:[mail.example.net]', // 'name:nexthop', e.g. 'smtp:[host]:port', or 'error:text'
		'sort_order' => 5, // 1 to 10
		'active' => 'y'
	);

	$transport_id = $client->mail_transport_add($session_id, $client_id, $params);
	echo "Transport ID: $transport_id\n";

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
	'domain' => 'example.org', // a domain or an address; not a mail domain of the same server
	'transport' => 'smtp:[mail.example.net]', // 'name:nexthop', e.g. 'smtp:[host]:port', or 'error:text'
	'sort_order' => 5, // 1 to 10
	'active' => 'y'
);

$transport_id = remote_call('mail_transport_add', array('session_id' => $session_id, 'client_id' => $client_id, 'params' => $params));
echo "Transport ID: $transport_id\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
