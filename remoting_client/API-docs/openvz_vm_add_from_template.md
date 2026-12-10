# openvz_vm_add_from_template

Adds a virtual server from an OS template and a VM template. It gets a free OpenVZ IP address, the next free
VEID and the values of the VM template.

## Parameters

- `session_id`: the session ID returned by login
- `client_id`: the ID of the client the virtual server belongs to (0: the admin)
- `ostemplate_id`: the ID of the OS template
- `template_id`: the ID of the VM template
- `override_params`: fields that replace the values of the template: server_id (take the IP address from this server), hostname, vm_password (default: a random password), start_boot, active, active_until_date and description (optional)

## Returns

The ID of the new virtual server.

## Notes

Needs the remote permission "OpenVZ VM functions". Fails with vm_ip_error when there is no free IP
address, with template_id_error or ostemplate_id_error for an unknown template.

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
	$ostemplate_id = 1;
	$template_id = 1;
	$override_params = array(
		'server_id' => 1,
		'hostname' => 'vm1.example.com',
		'vm_password' => 'Example-Pass-123'
	);

	$vm_id = $client->openvz_vm_add_from_template($session_id, $client_id, $ostemplate_id, $template_id, $override_params);
	echo "Virtual server ID: $vm_id\n";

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
$ostemplate_id = 1;
$template_id = 1;
$override_params = array(
	'server_id' => 1,
	'hostname' => 'vm1.example.com',
	'vm_password' => 'Example-Pass-123'
);

$vm_id = remote_call('openvz_vm_add_from_template', array('session_id' => $session_id, 'client_id' => $client_id, 'ostemplate_id' => $ostemplate_id, 'template_id' => $template_id, 'override_params' => $override_params));
echo "Virtual server ID: $vm_id\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
