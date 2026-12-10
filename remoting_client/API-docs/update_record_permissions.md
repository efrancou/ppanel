# update_record_permissions

Changes the owner and the permissions (sys_userid, sys_groupid, sys_perm_user, sys_perm_group) of records of
any ISPConfig table.

## Parameters

- `session_id`: the session ID returned by login
- `tablename`: the database table, e.g. 'web_domain' (it must have a single-column primary key)
- `index_field`: the column that selects the records, e.g. 'domain_id'
- `index_value`: the value of index_field; every record with this value is changed
- `permissions`: the fields to set (at least one): sys_userid (the ID of a panel user), sys_groupid (the ID of a group), sys_perm_user and sys_perm_group (letters of 'riud': read, insert, update, delete)

## Returns

True (also when no record matches).

## Notes

Needs the remote permission "Record permission changes". Each changed record gets a datalog entry, so
the servers apply the change.

## SOAP example

```php
<?php

require 'soap_config.php';

$client = new SoapClient(null, $soap_options);

try {
	$session_id = $client->login($username, $password);
	echo "Logged in. Session ID: $session_id\n";

	//* Set the function parameters.
	$tablename = 'web_domain';
	$index_field = 'domain_id';
	$index_value = 1;
	$permissions = array(
		'sys_perm_group' => 'riud'
	);

	$changed = $client->update_record_permissions($session_id, $tablename, $index_field, $index_value, $permissions);
	echo 'Changed: ' . ($changed ? 'yes' : 'no') . "\n";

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
$tablename = 'web_domain';
$index_field = 'domain_id';
$index_value = 1;
$permissions = array(
	'sys_perm_group' => 'riud'
);

$changed = remote_call('update_record_permissions', array('session_id' => $session_id, 'tablename' => $tablename, 'index_field' => $index_field, 'index_value' => $index_value, 'permissions' => $permissions));
echo 'Changed: ' . ($changed ? 'yes' : 'no') . "\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
