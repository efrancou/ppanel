# mail_policy_get

Returns a spamfilter policy.

## Parameters

- `session_id`: the session ID returned by login
- `primary_id`: the ID of the policy; -1 returns all policies, an array of field => value returns the matching records (% as wildcard, #OFFSET# and #LIMIT# for paging)

## Returns

The record as an array (field => value); with -1 or a filter array, an array of records.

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

	$policy = $client->mail_policy_get($session_id, $primary_id);
	print_r($policy);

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

$policy = remote_call('mail_policy_get', array('session_id' => $session_id, 'primary_id' => $primary_id));
print_r($policy);

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
