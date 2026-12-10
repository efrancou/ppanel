# sites_web_domain_backup_list

Lists the backups of a website (files and databases) that the servers have made.

## Parameters

- `session_id`: the session ID returned by login
- `site_id`: the ID of the website (optional, default null: the backups of all websites)

## Returns

An array of backup records (backup_id, server_id, parent_domain_id, backup_type 'web', 'mysql' or
'mongodb', backup_mode, backup_format, tstamp, filename, filesize, ...).

## Notes

Needs the remote permission of sites_web_domain_backup. The list is empty until the backup cron job of the
server has made a backup (backup_interval of the website).

## SOAP example

```php
<?php

require 'soap_config.php';

$client = new SoapClient(null, $soap_options);

try {
	$session_id = $client->login($username, $password);
	echo "Logged in. Session ID: $session_id\n";

	//* Set the function parameters.
	$site_id = 1;

	$backups = $client->sites_web_domain_backup_list($session_id, $site_id);
	print_r($backups);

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
$site_id = 1;

$backups = remote_call('sites_web_domain_backup_list', array('session_id' => $session_id, 'site_id' => $site_id));
print_r($backups);

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
