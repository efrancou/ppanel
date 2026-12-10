# mail_spamfilter_user_add

Adds a spamfilter user: the spamfilter policy and the white- and blacklists of a mailbox or domain.

## Parameters

- `session_id`: the session ID returned by login
- `client_id`: the ID of the client that owns the record (0: the admin)
- `params`: the fields of the spamfilter user (see the example; fields that are not sent get the default of the panel form)

## Returns

The ID of the new spamfilter user.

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
		'server_id' => 1, // a mail server that is not a mirror
		'priority' => 5, // 1 (lowest) to 10 (highest)
		'policy_id' => 0, // 0: inherit the policy, or the ID of a policy (mail_policy_add)
		'email' => 'info@example.com', // an address, 'user@', '@domain' for a whole domain, or '@' for all
		'fullname' => 'info@example.com', // a name for the list in the panel
		'local' => 'Y' // 'Y' or 'N'
	);

	$spamfilter_user_id = $client->mail_spamfilter_user_add($session_id, $client_id, $params);
	echo "Spamfilter user ID: $spamfilter_user_id\n";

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
	'server_id' => 1, // a mail server that is not a mirror
	'priority' => 5, // 1 (lowest) to 10 (highest)
	'policy_id' => 0, // 0: inherit the policy, or the ID of a policy (mail_policy_add)
	'email' => 'info@example.com', // an address, 'user@', '@domain' for a whole domain, or '@' for all
	'fullname' => 'info@example.com', // a name for the list in the panel
	'local' => 'Y' // 'Y' or 'N'
);

$spamfilter_user_id = remote_call('mail_spamfilter_user_add', array('session_id' => $session_id, 'client_id' => $client_id, 'params' => $params));
echo "Spamfilter user ID: $spamfilter_user_id\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
