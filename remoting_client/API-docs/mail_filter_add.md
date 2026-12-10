# mail_filter_add

Adds a Postfix content filter (a header or body check of the mail server).

## Parameters

- `session_id`: the session ID returned by login
- `client_id`: the ID of the client that owns the record (0: the admin)
- `params`: the fields of the filter (see the example; fields that are not sent get the default of the panel form)

## Returns

The ID of the new filter.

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
		'type' => 'header', // 'header', 'body', 'mime_header' or 'nested_header'
		'pattern' => '/^Subject: .*example offer/', // a Postfix regular expression, one line
		'data' => 'Message refused', // the text for the action, one line
		'action' => 'REJECT', // 'DISCARD', 'DUNNO', 'FILTER', 'HOLD', 'IGNORE', 'PREPEND', 'REDIRECT', 'REPLACE', 'REJECT' or 'WARN'
		'active' => 'y'
	);

	$content_filter_id = $client->mail_filter_add($session_id, $client_id, $params);
	echo "Filter ID: $content_filter_id\n";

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
	'type' => 'header', // 'header', 'body', 'mime_header' or 'nested_header'
	'pattern' => '/^Subject: .*example offer/', // a Postfix regular expression, one line
	'data' => 'Message refused', // the text for the action, one line
	'action' => 'REJECT', // 'DISCARD', 'DUNNO', 'FILTER', 'HOLD', 'IGNORE', 'PREPEND', 'REDIRECT', 'REPLACE', 'REJECT' or 'WARN'
	'active' => 'y'
);

$content_filter_id = remote_call('mail_filter_add', array('session_id' => $session_id, 'client_id' => $client_id, 'params' => $params));
echo "Filter ID: $content_filter_id\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
