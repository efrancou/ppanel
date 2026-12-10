# sites_web_folder_add

Adds a protected folder (HTTP basic authentication) to a website.

## Parameters

- `session_id`: the session ID returned by login
- `client_id`: the ID of the client that owns the website (0: the admin)
- `params`: the fields of the folder (see the example)

## Returns

The ID of the new folder.

## Notes

The users of the folder are added with sites_web_folder_user_add.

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
		'parent_domain_id' => 1, // the ID of the website (or of a vhost subdomain or alias domain)
		'path' => '/private/', // folder in the web folder of the website, '/': the whole website
		'active' => 'y'
	);

	$folder_id = $client->sites_web_folder_add($session_id, $client_id, $params);
	echo "Folder ID: $folder_id\n";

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
	'parent_domain_id' => 1, // the ID of the website (or of a vhost subdomain or alias domain)
	'path' => '/private/', // folder in the web folder of the website, '/': the whole website
	'active' => 'y'
);

$folder_id = remote_call('sites_web_folder_add', array('session_id' => $session_id, 'client_id' => $client_id, 'params' => $params));
echo "Folder ID: $folder_id\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
