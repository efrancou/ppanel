# ftptrafficquota_data

Returns the FTP traffic of the active websites, subdomains and alias domains of a client.

## Parameters

- `session_id`: the session ID returned by login
- `client_id`: the ID of the client (0: all websites)
- `lastdays`: also return the traffic of the last days (optional, default 0: no)

## Returns

An array with the domain as key and domain_id, this_month, this_year, last_month, last_year (and lastdays
when requested): uploaded plus downloaded bytes.

## Notes

Needs the remote permission of trafficquota_get_by_user.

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
	$lastdays = 7;

	$traffic = $client->ftptrafficquota_data($session_id, $client_id, $lastdays);
	print_r($traffic);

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
$lastdays = 7;

$traffic = remote_call('ftptrafficquota_data', array('session_id' => $session_id, 'client_id' => $client_id, 'lastdays' => $lastdays));
print_r($traffic);

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
