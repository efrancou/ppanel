# sites_aps_install_package

Installs an APS package into a website.

## Parameters

- `session_id`: the session ID returned by login
- `primary_id`: the ID of the package (the newest enabled version of the package is installed)
- `params`: the installation settings: - main_domain: the domain of the website - main_location: the folder below the document root of the website ('' installs into the document root) - license: 'on' accepts the license (needed when the package asks for it) - main_database_password: the password of the new database user (more than 8 characters, needed when the package uses a database) - the settings of the package, named by their SettingID (see sites_aps_get_package_settings)

## Returns

The ID of the new APS instance, false when the website's server or no database server is found.

## Notes

the website gets PHP-FPM or Fast-CGI with suEXEC when it uses another PHP mode. A package with a database
  gets a new database and database user of the website's client.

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
	$params = array(
		'main_domain' => 'example.com',
		'main_location' => 'app', // '' for the document root
		'license' => 'on',
		'main_database_password' => 'Example-Pass-123',
		'admin_name' => 'admin', // settings of the package: their SettingID and value
		'admin_password' => 'Example-Pass-123',
		'admin_email' => 'info@example.com'
	);

	$instance_id = $client->sites_aps_install_package($session_id, $primary_id, $params);
	echo "APS instance ID: $instance_id\n";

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
$params = array(
	'main_domain' => 'example.com',
	'main_location' => 'app', // '' for the document root
	'license' => 'on',
	'main_database_password' => 'Example-Pass-123',
	'admin_name' => 'admin', // settings of the package: their SettingID and value
	'admin_password' => 'Example-Pass-123',
	'admin_email' => 'info@example.com'
);

$instance_id = remote_call('sites_aps_install_package', array('session_id' => $session_id, 'primary_id' => $primary_id, 'params' => $params));
echo "APS instance ID: $instance_id\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
