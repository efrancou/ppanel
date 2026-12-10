# sites_cron_get

Returns a cron job.

## Parameters

- `session_id`: the session ID returned by login
- `cron_id`: the ID of the cron job

## Returns

The cron job record as an array.

## Notes

-1 as cron_id returns all cron jobs, an array of field => value (for example
  array('parent_domain_id' => 1)) returns the matching cron jobs ('%' in a value matches like SQL LIKE).

## SOAP example

```php
<?php

require 'soap_config.php';

$client = new SoapClient(null, $soap_options);

try {
	$session_id = $client->login($username, $password);
	echo "Logged in. Session ID: $session_id\n";

	//* Set the function parameters.
	$cron_id = 1;

	$cron_job = $client->sites_cron_get($session_id, $cron_id);
	print_r($cron_job);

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
$cron_id = 1;

$cron_job = remote_call('sites_cron_get', array('session_id' => $session_id, 'cron_id' => $cron_id));
print_r($cron_job);

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
