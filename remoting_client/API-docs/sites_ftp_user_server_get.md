# sites_ftp_user_server_get

Returns the configuration of the server an FTP user is on.

## Parameters

- `session_id`: the session ID returned by login
- `ftp_user`: the user name of the FTP user

## Returns

The 'server' section of the server configuration as an array (hostname, ip_address, ...), false when
  there is no FTP user with that name.

## Notes

also needs the remote permission of server_get.

## SOAP example

```php
<?php

require 'soap_config.php';

$client = new SoapClient(null, $soap_options);

try {
	$session_id = $client->login($username, $password);
	echo "Logged in. Session ID: $session_id\n";

	//* Set the function parameters.
	$ftp_user = 'exampleftp';

	$server = $client->sites_ftp_user_server_get($session_id, $ftp_user);
	print_r($server);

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
$ftp_user = 'exampleftp';

$server = remote_call('sites_ftp_user_server_get', array('session_id' => $session_id, 'ftp_user' => $ftp_user));
print_r($server);

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
