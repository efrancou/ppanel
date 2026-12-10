# sites_database_add

Adds a database to a website.

## Parameters

- `session_id`: the session ID returned by login
- `client_id`: the ID of the client that owns the database (the client of the website)
- `params`: the fields of the database: - server_id: the database server - parent_domain_id: the ID of the website - type: 'mysql' ('postgresql' when PostgreSQL databases are enabled in the system settings) - database_name: 2 to 64 letters, digits and '_', unique on the server (the API does not add the prefix of the panel) - database_user_id: the ID of the database user (see sites_database_user_add), database_ro_user_id: the ID of a read-only user or 0; both users must belong to the client of the website - database_quota: MB, -1: unlimited - database_charset: '' (default of the server), 'latin1', 'utf8' or 'utf8mb4' - remote_access: 'y' allows access from the hosts in remote_ips (IP addresses and host names, separated by commas; empty: every host) - backup_interval: 'none', 'daily', 'weekly' or 'monthly', backup_copies: the number of backups to keep - active: 'y' or 'n'

## Returns

The ID of the new database.

## Notes

when the database exists already on the server, the server removes the new record again.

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
		'type' => 'mysql', // 'mysql' or 'postgresql'
		'database_name' => 'exampledb',
		'database_user_id' => 1,
		'database_ro_user_id' => 0, // 0: no read-only user
		'database_quota' => -1, // MB, -1: unlimited
		'database_charset' => 'utf8mb4', // '', 'latin1', 'utf8' or 'utf8mb4'
		'remote_access' => 'n',
		'remote_ips' => '', // IP addresses and host names, separated by commas
		'backup_interval' => 'none', // 'none', 'daily', 'weekly' or 'monthly'
		'backup_copies' => 1,
		'active' => 'y'
	);

	$database_id = $client->sites_database_add($session_id, $client_id, $params);
	echo "Database ID: $database_id\n";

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
	'type' => 'mysql', // 'mysql' or 'postgresql'
	'database_name' => 'exampledb',
	'database_user_id' => 1,
	'database_ro_user_id' => 0, // 0: no read-only user
	'database_quota' => -1, // MB, -1: unlimited
	'database_charset' => 'utf8mb4', // '', 'latin1', 'utf8' or 'utf8mb4'
	'remote_access' => 'n',
	'remote_ips' => '', // IP addresses and host names, separated by commas
	'backup_interval' => 'none', // 'none', 'daily', 'weekly' or 'monthly'
	'backup_copies' => 1,
	'active' => 'y'
);

$database_id = remote_call('sites_database_add', array('session_id' => $session_id, 'client_id' => $client_id, 'params' => $params));
echo "Database ID: $database_id\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
