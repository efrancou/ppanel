# sites_webdav_user_add

Adds a WebDAV user to a website (Apache servers only).

## Parameters

- `session_id`: the session ID returned by login
- `client_id`: the ID of the client that owns the website (0: the admin)
- `params`: the fields of the WebDAV user (see the example)

## Returns

The ID of the new WebDAV user.

## Notes

The password is stored as the digest of username, dir and password. Callers that send this digest instead
of the password also send '_ispconfig_pw_crypted' => 1. The API adds no user name prefix: username is the full
login name.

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
	$params = array(
		'server_id' => 1,
		'parent_domain_id' => 1, // the ID of the website
		'username' => 'exampledav', // letters, digits, '_', '.', '-' and '@', up to 64 characters, unique
		'password' => 'Example-Pass-123',
		'dir' => 'files', // folder in the webdav folder of the website: letters, digits, '_', '-' and '.', not starting with a dot, up to 64 characters
		'active' => 'y'
	);

	$webdav_user_id = $client->sites_webdav_user_add($session_id, $client_id, $params);
	echo "WebDAV user ID: $webdav_user_id\n";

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
$params = array(
	'server_id' => 1,
	'parent_domain_id' => 1, // the ID of the website
	'username' => 'exampledav', // letters, digits, '_', '.', '-' and '@', up to 64 characters, unique
	'password' => 'Example-Pass-123',
	'dir' => 'files', // folder in the webdav folder of the website: letters, digits, '_', '-' and '.', not starting with a dot, up to 64 characters
	'active' => 'y'
);

$webdav_user_id = remote_call('sites_webdav_user_add', array('session_id' => $session_id, 'client_id' => $client_id, 'params' => $params));
echo "WebDAV user ID: $webdav_user_id\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
