# monitor_jobqueue_count

Counts the pending changes (datalog entries) that a server has not processed yet.

## Parameters

- `session_id`: the session ID returned by login
- `server_id`: the ID of the server (optional, default 0: all servers)

## Returns

The number of pending changes.

## Notes

Needs the remote permission "Monitor functions". A mirror server also counts the pending changes of
its master server.

## SOAP example

```php
<?php

require 'soap_config.php';

$client = new SoapClient(null, $soap_options);

try {
	$session_id = $client->login($username, $password);
	echo "Logged in. Session ID: $session_id\n";

	//* Set the function parameters.
	$server_id = 1;

	$jobqueue_count = $client->monitor_jobqueue_count($session_id, $server_id);
	echo "Pending changes: $jobqueue_count\n";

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
$server_id = 1;

$jobqueue_count = remote_call('monitor_jobqueue_count', array('session_id' => $session_id, 'server_id' => $server_id));
echo "Pending changes: $jobqueue_count\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
