# sites_shell_user_add

Adds a shell (SSH) user to a website.

## Parameters

- `session_id`: the session ID returned by login
- `client_id`: the ID of the client that owns the shell user (the client of the website)
- `params`: the fields of the shell user: - server_id: the server of the website - parent_domain_id: the ID of the website - username: letters, digits, '_', '.' and '-', up to 32 characters, unique (the API does not add the prefix of the panel) - password: the password in plain text - chroot: 'no' or 'jailkit' (optional, default 'no') - quota_size: MB, -1: unlimited - puser, pgroup: the system user and group of the website (system_user and system_group of sites_web_domain_get) - shell: the login shell - dir: the document root of the website or a folder below it - ssh_rsa: public keys in authorized_keys format, one per line ('' for none) - active: 'y' or 'n'

## Returns

The ID of the new shell user.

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
		'username' => 'exampleshell',
		'password' => 'Example-Pass-123',
		'chroot' => 'no', // 'no' or 'jailkit'
		'quota_size' => -1, // MB, -1: unlimited
		'active' => 'y',
		'puser' => 'web1', // system user of the website
		'pgroup' => 'client1', // system group of the website
		'shell' => '/bin/bash',
		'dir' => '/var/www/clients/client1/web1', // document root of the website or a folder below it
		'ssh_rsa' => '' // public keys, one per line
	);

	$shell_user_id = $client->sites_shell_user_add($session_id, $client_id, $params);
	echo "Shell user ID: $shell_user_id\n";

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
	'username' => 'exampleshell',
	'password' => 'Example-Pass-123',
	'chroot' => 'no', // 'no' or 'jailkit'
	'quota_size' => -1, // MB, -1: unlimited
	'active' => 'y',
	'puser' => 'web1', // system user of the website
	'pgroup' => 'client1', // system group of the website
	'shell' => '/bin/bash',
	'dir' => '/var/www/clients/client1/web1', // document root of the website or a folder below it
	'ssh_rsa' => '' // public keys, one per line
);

$shell_user_id = remote_call('sites_shell_user_add', array('session_id' => $session_id, 'client_id' => $client_id, 'params' => $params));
echo "Shell user ID: $shell_user_id\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
