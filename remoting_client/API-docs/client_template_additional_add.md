# client_template_additional_add

Assigns an additional client template to a client. The limits of the client are recalculated from its
templates.

## Parameters

- `session_id`: the session ID returned by login
- `client_id`: the ID of the client
- `template_id`: the ID of an additional client template (see client_templates_get_all, template_type 'a')

## Returns

The ID of the assignment (assigned_template_id), needed for client_template_additional_delete.

## Notes

Needs the remote permission "Client functions" (client_update). A template can be assigned more than
once. Fails with invalid_client_id or invalid_template_id for an unknown client or template.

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
	$template_id = 1;

	$assigned_template_id = $client->client_template_additional_add($session_id, $client_id, $template_id);
	echo "Assignment ID: $assigned_template_id\n";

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
$template_id = 1;

$assigned_template_id = remote_call('client_template_additional_add', array('session_id' => $session_id, 'client_id' => $client_id, 'template_id' => $template_id));
echo "Assignment ID: $assigned_template_id\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
