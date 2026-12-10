# mail_domain_get_by_domain

Returns the mail domain records with the given domain name.

## Parameters

- `session_id`: the session ID returned by login
- `domain`: the domain name, e.g. example.com

## Returns

An array of mail domain records (empty when no mail domain has this name).

## SOAP example

```php
<?php

require 'soap_config.php';

$client = new SoapClient(null, $soap_options);

try {
	$session_id = $client->login($username, $password);
	echo "Logged in. Session ID: $session_id\n";

	//* Set the function parameters.
	$domain = 'example.com';

	$mail_domains = $client->mail_domain_get_by_domain($session_id, $domain);
	print_r($mail_domains);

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
$domain = 'example.com';

$mail_domains = remote_call('mail_domain_get_by_domain', array('session_id' => $session_id, 'domain' => $domain));
print_r($mail_domains);

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
