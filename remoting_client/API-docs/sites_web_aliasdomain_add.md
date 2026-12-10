# sites_web_aliasdomain_add

Adds an alias domain to a website: the website answers also for this domain (or redirects it).

## Parameters

- `session_id`: the session ID returned by login
- `client_id`: the ID of the client that owns the website (0: the admin)
- `params`: the fields of the alias domain (see the example)

## Returns

The ID of the new alias domain.

## Notes

For an alias domain with its own folder in the website use sites_web_vhost_aliasdomain_add.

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
		'server_id' => 1,
		'domain' => 'example.net',
		'type' => 'alias',
		'parent_domain_id' => 1, // the ID of the website
		'subdomain' => 'www', // auto subdomain: 'none', 'www' or '*'
		'redirect_type' => '', // '' (no redirect), 'no', 'R', 'L', 'R,L', 'R=301,L', 'last', 'break', 'redirect', 'permanent' or 'proxy'
		'redirect_path' => '', // URL (https://...) or path in the website (/folder/) for a redirect
		'seo_redirect' => '', // '', 'non_www_to_www', 'www_to_non_www', '*_domain_tld_to_domain_tld', '*_domain_tld_to_www_domain_tld', '*_to_domain_tld' or '*_to_www_domain_tld'
		'ssl_letsencrypt_exclude' => 'n', // 'y': not in the Let's Encrypt certificate of the website
		'active' => 'y'
	);

	$alias_domain_id = $client->sites_web_aliasdomain_add($session_id, $client_id, $params);
	echo "Alias domain ID: $alias_domain_id\n";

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
	'server_id' => 1,
	'domain' => 'example.net',
	'type' => 'alias',
	'parent_domain_id' => 1, // the ID of the website
	'subdomain' => 'www', // auto subdomain: 'none', 'www' or '*'
	'redirect_type' => '', // '' (no redirect), 'no', 'R', 'L', 'R,L', 'R=301,L', 'last', 'break', 'redirect', 'permanent' or 'proxy'
	'redirect_path' => '', // URL (https://...) or path in the website (/folder/) for a redirect
	'seo_redirect' => '', // '', 'non_www_to_www', 'www_to_non_www', '*_domain_tld_to_domain_tld', '*_domain_tld_to_www_domain_tld', '*_to_domain_tld' or '*_to_www_domain_tld'
	'ssl_letsencrypt_exclude' => 'n', // 'y': not in the Let's Encrypt certificate of the website
	'active' => 'y'
);

$alias_domain_id = remote_call('sites_web_aliasdomain_add', array('session_id' => $session_id, 'client_id' => $client_id, 'params' => $params));
echo "Alias domain ID: $alias_domain_id\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
