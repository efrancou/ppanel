# openvz_ip_get

Reads an IP address for virtual servers.

## Parameters

- `session_id`: the session ID returned by login
- `ip_id`: the ID of the IP address. Pass -1 as ip_id to get all records, or an array of field => value as filter (a value with % is compared with LIKE; #OFFSET# and #LIMIT# page the result).

## Returns

The IP address record as array (a list of records for -1 or a filter).

## Notes

Needs the remote permission "OpenVZ VM functions".

## SOAP example

```php
<?php

require 'soap_config.php';

$client = new SoapClient(null, $soap_options);

try {
	$session_id = $client->login($username, $password);
	echo "Logged in. Session ID: $session_id\n";

	//* Set the function parameters.
	$ip_id = 1;

	$ip_record = $client->openvz_ip_get($session_id, $ip_id);
	print_r($ip_record);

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
$ip_id = 1;

$ip_record = remote_call('openvz_ip_get', array('session_id' => $session_id, 'ip_id' => $ip_id));
print_r($ip_record);

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
