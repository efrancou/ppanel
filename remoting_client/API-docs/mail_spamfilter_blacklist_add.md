# mail_spamfilter_blacklist_add

Adds a spamfilter blacklist entry: mail from the address is always handled as spam for the spamfilter user.

## Parameters

- `session_id`: the session ID returned by login
- `client_id`: the ID of the client that owns the record (0: the admin)
- `params`: the fields of the entry (see the example; fields that are not sent get the default of the panel form)

## Returns

The ID of the new entry.

## Notes

The entry is stored in the blacklist (wb = B), a sent wb is ignored.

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
		'server_id' => 1, // the server of the spamfilter user
		'rid' => 1, // the ID of the spamfilter user (mail_spamfilter_user_add)
		'email' => 'spammer@example.net', // the sender: an address, '@' and a domain, or a domain
		'priority' => 5, // 1 (lowest) to 10 (highest)
		'active' => 'y'
	);

	$wblist_id = $client->mail_spamfilter_blacklist_add($session_id, $client_id, $params);
	echo "Blacklist entry ID: $wblist_id\n";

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
	'server_id' => 1, // the server of the spamfilter user
	'rid' => 1, // the ID of the spamfilter user (mail_spamfilter_user_add)
	'email' => 'spammer@example.net', // the sender: an address, '@' and a domain, or a domain
	'priority' => 5, // 1 (lowest) to 10 (highest)
	'active' => 'y'
);

$wblist_id = remote_call('mail_spamfilter_blacklist_add', array('session_id' => $session_id, 'client_id' => $client_id, 'params' => $params));
echo "Blacklist entry ID: $wblist_id\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
