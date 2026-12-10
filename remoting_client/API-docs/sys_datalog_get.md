# sys_datalog_get

Reads a datalog entry: the record of a change that the servers apply (table, action, old and new values).

## Parameters

- `session_id`: the session ID returned by login
- `datalog_id`: the ID of the datalog entry (greater than 0)
- `newer`: true: also return all newer entries (optional, default false)

## Returns

An array of datalog entries (newest first) with datalog_id, server_id, dbtable, dbidx, action,
tstamp, user, data (serialized old and new record, password fields are left out), status and error.

## Notes

Needs the remote permission "Datalog functions". Fails with invalid_datalog_id for an ID below 1.

## SOAP example

```php
<?php

require 'soap_config.php';

$client = new SoapClient(null, $soap_options);

try {
	$session_id = $client->login($username, $password);
	echo "Logged in. Session ID: $session_id\n";

	//* Set the function parameters.
	$datalog_id = 1;
	$newer = false;

	$datalog = $client->sys_datalog_get($session_id, $datalog_id, $newer);
	print_r($datalog);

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
$datalog_id = 1;
$newer = false;

$datalog = remote_call('sys_datalog_get', array('session_id' => $session_id, 'datalog_id' => $datalog_id, 'newer' => $newer));
print_r($datalog);

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
