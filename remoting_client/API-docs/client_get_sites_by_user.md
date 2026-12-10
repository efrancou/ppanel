# client_get_sites_by_user

Lists the websites (vhost) that a panel user or group may read.

## Parameters

- `session_id`: the session ID returned by login
- `sys_userid`: the ID of the panel user (sys_user.userid)
- `sys_groupid`: the ID of a group, or several group IDs separated by commas

## Returns

An array of websites with domain, domain_id, document_root and active.

## SOAP example

```php
<?php

require 'soap_config.php';

$client = new SoapClient(null, $soap_options);

try {
	$session_id = $client->login($username, $password);
	echo "Logged in. Session ID: $session_id\n";

	//* Set the function parameters.
	$sys_userid = 1;
	$sys_groupid = '1'; // one group ID or a comma list, e.g. '1,2'

	$sites = $client->client_get_sites_by_user($session_id, $sys_userid, $sys_groupid);
	print_r($sites);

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
$sys_userid = 1;
$sys_groupid = '1'; // one group ID or a comma list, e.g. '1,2'

$sites = remote_call('client_get_sites_by_user', array('session_id' => $session_id, 'sys_userid' => $sys_userid, 'sys_groupid' => $sys_groupid));
print_r($sites);

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
