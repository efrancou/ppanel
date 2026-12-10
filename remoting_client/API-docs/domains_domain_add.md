# domains_domain_add

Adds a domain to the domain module (Clients > Domains). With the domain module on (System > Interface > Main
Config > Domains), clients can only create websites, mail domains and DNS zones for the domains that are
assigned to them there.

## Parameters

- `session_id`: the session ID returned by login
- `client_id`: the ID of the client the domain is assigned to (0: the admin)
- `params`: the fields of the domain: domain (the domain name, unique)

## Returns

The ID of the new domain.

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
		'domain' => 'shop.example.com'
	);

	$domain_id = $client->domains_domain_add($session_id, $client_id, $params);
	echo "Domain ID: $domain_id\n";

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
	'domain' => 'shop.example.com'
);

$domain_id = remote_call('domains_domain_add', array('session_id' => $session_id, 'client_id' => $client_id, 'params' => $params));
echo "Domain ID: $domain_id\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
