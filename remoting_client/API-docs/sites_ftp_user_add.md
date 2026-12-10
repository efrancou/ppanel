# sites_ftp_user_add

Adds an FTP user to a website.

## Parameters

- `session_id`: the session ID returned by login
- `client_id`: the ID of the client that owns the FTP user (the client of the website)
- `params`: the fields of the FTP user: - server_id: the server of the website - parent_domain_id: the ID of the website - username: letters, digits, '_', '.', '-', '@' and '+', up to 64 characters, unique (the API does not add the prefix of the panel) - password: the password in plain text - quota_size: MB, -1: unlimited - uid, gid: the system user and group of the website (system_user and system_group of sites_web_domain_get) - dir: the document root of the website or a folder below it - quota_files: maximum number of files, ul_ratio/dl_ratio: upload/download ratio, ul_bandwidth/dl_bandwidth: KB/s; -1: unlimited - active: 'y' or 'n'

## Returns

The ID of the new FTP user.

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
		'parent_domain_id' => 1,
		'username' => 'exampleftp',
		'password' => 'Example-Pass-123',
		'quota_size' => -1, // MB, -1: unlimited
		'active' => 'y',
		'uid' => 'web1', // system user of the website
		'gid' => 'client1', // system group of the website
		'dir' => '/var/www/clients/client1/web1', // document root of the website or a folder below it
		'quota_files' => -1,
		'ul_ratio' => -1,
		'dl_ratio' => -1,
		'ul_bandwidth' => -1, // KB/s, -1: unlimited
		'dl_bandwidth' => -1 // KB/s, -1: unlimited
	);

	$ftp_user_id = $client->sites_ftp_user_add($session_id, $client_id, $params);
	echo "FTP user ID: $ftp_user_id\n";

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
	'parent_domain_id' => 1,
	'username' => 'exampleftp',
	'password' => 'Example-Pass-123',
	'quota_size' => -1, // MB, -1: unlimited
	'active' => 'y',
	'uid' => 'web1', // system user of the website
	'gid' => 'client1', // system group of the website
	'dir' => '/var/www/clients/client1/web1', // document root of the website or a folder below it
	'quota_files' => -1,
	'ul_ratio' => -1,
	'dl_ratio' => -1,
	'ul_bandwidth' => -1, // KB/s, -1: unlimited
	'dl_bandwidth' => -1 // KB/s, -1: unlimited
);

$ftp_user_id = remote_call('sites_ftp_user_add', array('session_id' => $session_id, 'client_id' => $client_id, 'params' => $params));
echo "FTP user ID: $ftp_user_id\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
