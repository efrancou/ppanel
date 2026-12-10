# openvz_ostemplate_add

Adds an OS template for virtual servers (VServer > OS Templates).

## Parameters

- `session_id`: the session ID returned by login
- `client_id`: the ID of the client the record belongs to (0: the admin)
- `params`: the fields of the OS template (see the example)

## Returns

The ID of the new OS template.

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
	$client_id = 0;
	$params = array(
		'template_name' => 'Debian 12',
		'template_file' => 'debian-12-x86_64', // file name of the template cache on the server, without .tar.gz
		'server_id' => 1, // an OpenVZ server
		'allservers' => 'y', // 'y': the template is available on all OpenVZ servers
		'active' => 'y',
		'description' => ''
	);

	$ostemplate_id = $client->openvz_ostemplate_add($session_id, $client_id, $params);
	echo "OS template ID: $ostemplate_id\n";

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
$client_id = 0;
$params = array(
	'template_name' => 'Debian 12',
	'template_file' => 'debian-12-x86_64', // file name of the template cache on the server, without .tar.gz
	'server_id' => 1, // an OpenVZ server
	'allservers' => 'y', // 'y': the template is available on all OpenVZ servers
	'active' => 'y',
	'description' => ''
);

$ostemplate_id = remote_call('openvz_ostemplate_add', array('session_id' => $session_id, 'client_id' => $client_id, 'params' => $params));
echo "OS template ID: $ostemplate_id\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
