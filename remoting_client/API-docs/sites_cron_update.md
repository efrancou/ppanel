# sites_cron_update

Changes a cron job.

## Parameters

- `session_id`: the session ID returned by login
- `client_id`: the ID of the client that owns the cron job
- `cron_id`: the ID of the cron job
- `params`: the fields to change (see sites_cron_add); fields that are not sent keep their value

## Returns

The number of changed records (1, or 0 when nothing changed).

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
	$cron_id = 1;
	$params = array(
		'run_min' => '15',
		'run_hour' => '4'
	);

	$affected_rows = $client->sites_cron_update($session_id, $client_id, $cron_id, $params);
	echo "Changed records: $affected_rows\n";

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
$cron_id = 1;
$params = array(
	'run_min' => '15',
	'run_hour' => '4'
);

$affected_rows = remote_call('sites_cron_update', array('session_id' => $session_id, 'client_id' => $client_id, 'cron_id' => $cron_id, 'params' => $params));
echo "Changed records: $affected_rows\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
