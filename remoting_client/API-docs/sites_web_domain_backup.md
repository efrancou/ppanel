# sites_web_domain_backup

Asks the server to download, restore or delete a backup of a website.

## Parameters

- `session_id`: the session ID returned by login
- `primary_id`: the ID of the backup (backup_id from sites_web_domain_backup_list)
- `action_type`: 'backup_download' (copies the backup into the folder 'backup' of the website for download), 'backup_restore' (restores the files or the database) or 'backup_delete' (deletes the backup)

## Returns

True when the action is queued; the server runs it with its next cron run.

## Notes

An unknown backup ID is refused (invalid_backup_id), an unknown action (invalid_action), and a second
action of the same type while the first one is pending (duplicate_action).

## SOAP example

```php
<?php

require 'soap_config.php';

$client = new SoapClient(null, $soap_options);

try {
	$session_id = $client->login($username, $password);
	echo "Logged in. Session ID: $session_id\n";

	//* Set the function parameters.
	$primary_id = 1;
	$action_type = 'backup_download'; // 'backup_download', 'backup_restore' or 'backup_delete'

	$queued = $client->sites_web_domain_backup($session_id, $primary_id, $action_type);
	echo "Action queued: " . ($queued ? 'yes' : 'no') . "\n";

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
$primary_id = 1;
$action_type = 'backup_download'; // 'backup_download', 'backup_restore' or 'backup_delete'

$queued = remote_call('sites_web_domain_backup', array('session_id' => $session_id, 'primary_id' => $primary_id, 'action_type' => $action_type));
echo "Action queued: " . ($queued ? 'yes' : 'no') . "\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
