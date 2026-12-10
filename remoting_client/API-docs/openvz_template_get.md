# openvz_template_get

Reads a template for virtual servers.

## Parameters

- `session_id`: the session ID returned by login
- `template_id`: the ID of the template. Pass -1 as template_id to get all records, or an array of field => value as filter (a value with % is compared with LIKE; #OFFSET# and #LIMIT# page the result).

## Returns

The template record as array (a list of records for -1 or a filter).

## Notes

Needs the remote permission "OpenVZ VM functions".

## SOAP example

```php
<?php

require 'soap_config.php';

$client = new SoapClient(null, $soap_options);

try {
	$session_id = $client->login($username, $password);
	echo "Logged in. Session ID: $session_id\n";

	//* Set the function parameters.
	$template_id = 1;

	$template_record = $client->openvz_template_get($session_id, $template_id);
	print_r($template_record);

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
$template_id = 1;

$template_record = remote_call('openvz_template_get', array('session_id' => $session_id, 'template_id' => $template_id));
print_r($template_record);

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
