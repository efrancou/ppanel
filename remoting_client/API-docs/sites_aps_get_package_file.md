# sites_aps_get_package_file

Returns the icon or a screenshot of an APS package.

## Parameters

- `session_id`: the session ID returned by login
- `primary_id`: the ID of the package
- `filename`: the file name of the icon or of a screenshot, as in Icon and Screenshots of sites_aps_get_package_details

## Returns

The content of the file, base64 encoded.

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
	$filename = 'icon.png';

	$file_data = $client->sites_aps_get_package_file($session_id, $primary_id, $filename);
	echo 'File size: ' . strlen(base64_decode($file_data)) . " bytes\n";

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
$filename = 'icon.png';

$file_data = remote_call('sites_aps_get_package_file', array('session_id' => $session_id, 'primary_id' => $primary_id, 'filename' => $filename));
echo 'File size: ' . strlen(base64_decode($file_data)) . " bytes\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
