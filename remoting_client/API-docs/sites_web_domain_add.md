# sites_web_domain_add

Adds a website.

## Parameters

- `session_id`: the session ID returned by login
- `client_id`: the ID of the client that owns the website (0: the admin)
- `params`: the fields of the website (see the example)
- `readonly`: true: the client can not change the website in the panel (optional, default false)

## Returns

The ID of the new website.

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
		'ip_address' => '*', // '*' or an IPv4 address of the server
		'domain' => 'example.com',
		'type' => 'vhost',
		'parent_domain_id' => 0,
		'vhost_type' => 'name',
		'hd_quota' => -1, // MB, -1: unlimited
		'traffic_quota' => -1, // MB, -1: unlimited
		'cgi' => 'n',
		'ssi' => 'n',
		'suexec' => 'y',
		'errordocs' => 1,
		'subdomain' => 'www', // auto subdomain: 'none', 'www' or '*'
		'php' => 'php-fpm', // 'no', 'php-fpm', 'fast-cgi', 'cgi', 'mod' or 'suphp' (as enabled for the server and the client)
		'server_php_id' => 0, // 0: default PHP version of the server, or the ID of an additional PHP version
		'php_fpm_use_socket' => 'y',
		'pm' => 'ondemand', // 'ondemand', 'dynamic' or 'static'
		'pm_max_children' => 10,
		'pm_start_servers' => 2,
		'pm_min_spare_servers' => 1,
		'pm_max_spare_servers' => 5,
		'pm_process_idle_timeout' => 10,
		'pm_max_requests' => 0,
		'redirect_type' => '',
		'redirect_path' => '',
		'ssl' => 'n',
		'ssl_letsencrypt' => 'n',
		'stats_type' => '', // '', 'awstats', 'goaccess' or 'webalizer'
		'allow_override' => 'All',
		'apache_directives' => '',
		'php_open_basedir' => '', // empty: the default of the server
		'custom_php_ini' => '',
		'backup_interval' => 'none', // 'none', 'daily', 'weekly' or 'monthly'
		'backup_copies' => 1,
		'active' => 'y',
		'http_port' => 80,
		'https_port' => 443
	);
	$readonly = false;

	$website_id = $client->sites_web_domain_add($session_id, $client_id, $params, $readonly);
	echo "Website ID: $website_id\n";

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
	'ip_address' => '*', // '*' or an IPv4 address of the server
	'domain' => 'example.com',
	'type' => 'vhost',
	'parent_domain_id' => 0,
	'vhost_type' => 'name',
	'hd_quota' => -1, // MB, -1: unlimited
	'traffic_quota' => -1, // MB, -1: unlimited
	'cgi' => 'n',
	'ssi' => 'n',
	'suexec' => 'y',
	'errordocs' => 1,
	'subdomain' => 'www', // auto subdomain: 'none', 'www' or '*'
	'php' => 'php-fpm', // 'no', 'php-fpm', 'fast-cgi', 'cgi', 'mod' or 'suphp' (as enabled for the server and the client)
	'server_php_id' => 0, // 0: default PHP version of the server, or the ID of an additional PHP version
	'php_fpm_use_socket' => 'y',
	'pm' => 'ondemand', // 'ondemand', 'dynamic' or 'static'
	'pm_max_children' => 10,
	'pm_start_servers' => 2,
	'pm_min_spare_servers' => 1,
	'pm_max_spare_servers' => 5,
	'pm_process_idle_timeout' => 10,
	'pm_max_requests' => 0,
	'redirect_type' => '',
	'redirect_path' => '',
	'ssl' => 'n',
	'ssl_letsencrypt' => 'n',
	'stats_type' => '', // '', 'awstats', 'goaccess' or 'webalizer'
	'allow_override' => 'All',
	'apache_directives' => '',
	'php_open_basedir' => '', // empty: the default of the server
	'custom_php_ini' => '',
	'backup_interval' => 'none', // 'none', 'daily', 'weekly' or 'monthly'
	'backup_copies' => 1,
	'active' => 'y',
	'http_port' => 80,
	'https_port' => 443
);
$readonly = false;

$website_id = remote_call('sites_web_domain_add', array('session_id' => $session_id, 'client_id' => $client_id, 'params' => $params, 'readonly' => $readonly));
echo "Website ID: $website_id\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
