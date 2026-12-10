# openvz_template_update

Changes a template for virtual servers. Existing virtual servers keep their values.

## Parameters

- `session_id`: the session ID returned by login
- `client_id`: the ID of the client the record belongs to (0: the admin)
- `template_id`: the ID of the template
- `params`: the fields to change, see openvz_template_add (fields that are not sent keep their value)

## Returns

The number of changed records.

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
	$client_id = 0;
	$template_id = 1;
	$params = array(
		'ram' => 512,
		'ram_burst' => 1024
	);

	$affected_rows = $client->openvz_template_update($session_id, $client_id, $template_id, $params);
	echo "Changed records: $affected_rows\n";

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
$client_id = 0;
$template_id = 1;
$params = array(
	'ram' => 512,
	'ram_burst' => 1024
);

$affected_rows = remote_call('openvz_template_update', array('session_id' => $session_id, 'client_id' => $client_id, 'template_id' => $template_id, 'params' => $params));
echo "Changed records: $affected_rows\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
