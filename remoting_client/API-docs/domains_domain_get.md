# domains_domain_get

Reads a domain of the domain module.

## Parameters

- `session_id`: the session ID returned by login
- `primary_id`: the ID of the domain. Pass -1 as primary_id to get all records, or an array of field => value as filter (a value with % is compared with LIKE; #OFFSET# and #LIMIT# page the result).

## Returns

The domain record as array (a list of records for -1 or a filter).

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

	$domain_record = $client->domains_domain_get($session_id, $primary_id);
	print_r($domain_record);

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

$domain_record = remote_call('domains_domain_get', array('session_id' => $session_id, 'primary_id' => $primary_id));
print_r($domain_record);

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
