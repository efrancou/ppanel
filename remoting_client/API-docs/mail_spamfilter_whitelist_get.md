# mail_spamfilter_whitelist_get

Returns a spamfilter whitelist entry.

## Parameters

- `session_id`: the session ID returned by login
- `primary_id`: the ID of the entry; -1 returns all whitelist entries, an array of field => value returns the matching whitelist entries (% as wildcard, #OFFSET# and #LIMIT# for paging)

## Returns

The record as an array (field => value), null for an entry of the blacklist; with -1 or a filter array,
an array of records.

## SOAP example

```php
<?php

require 'soap_config.php';

$client = new SoapClient(null, $soap_options);

try {
	$session_id = $client->login($username, $password);
	echo "Logged in. Session ID: $session_id\n";

	//* Set the function parameters.
	$primary_id = 1;

	$whitelist_entry = $client->mail_spamfilter_whitelist_get($session_id, $primary_id);
	print_r($whitelist_entry);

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
$primary_id = 1;

$whitelist_entry = remote_call('mail_spamfilter_whitelist_get', array('session_id' => $session_id, 'primary_id' => $primary_id));
print_r($whitelist_entry);

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
