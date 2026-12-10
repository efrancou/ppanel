# openvz_get_free_ip

Finds a free IP address for a virtual server (an OpenVZ IP that is not reserved and not used by a virtual
server).

## Parameters

- `session_id`: the session ID returned by login
- `server_id`: the ID of the OpenVZ server (optional, default 0: any server)

## Returns

An array with ip_address_id, server_id and ip_address.

## Notes

Needs the remote permission "OpenVZ VM functions". Fails with no_free_ip when there is no free
address.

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

	$free_ip = $client->openvz_get_free_ip($session_id, $server_id);
	print_r($free_ip);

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

$free_ip = remote_call('openvz_get_free_ip', array('session_id' => $session_id, 'server_id' => $server_id));
print_r($free_ip);

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
