# sites_web_vhost_aliasdomain_add

Adds an alias domain with its own folder in a website (own vhost, runs as the user of the website).

## Parameters

- `session_id`: the session ID returned by login
- `client_id`: the ID of the client that owns the website (0: the admin)
- `params`: the fields of the alias domain (see the example; the website fields of sites_web_domain_add that apply to it)

## Returns

The ID of the new alias domain.

## Notes

Document root, system user and system group are taken from the website. Needs the remote permission of
sites_web_aliasdomain_add.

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
		'ip_address' => '*', // '*' or an IPv4 address of the server (usually the one of the website)
		'domain' => 'example.org',
		'type' => 'vhostalias',
		'parent_domain_id' => 1, // the ID of the website
		'web_folder' => 'alias', // folder in the website for the files of this domain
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
		'backup_interval' => 'none',
		'backup_copies' => 1,
		'active' => 'y',
		'http_port' => 80,
		'https_port' => 443
	);

	$alias_domain_id = $client->sites_web_vhost_aliasdomain_add($session_id, $client_id, $params);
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
	'ip_address' => '*', // '*' or an IPv4 address of the server (usually the one of the website)
	'domain' => 'example.org',
	'type' => 'vhostalias',
	'parent_domain_id' => 1, // the ID of the website
	'web_folder' => 'alias', // folder in the website for the files of this domain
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
	'backup_interval' => 'none',
	'backup_copies' => 1,
	'active' => 'y',
	'http_port' => 80,
	'https_port' => 443
);

$alias_domain_id = remote_call('sites_web_vhost_aliasdomain_add', array('session_id' => $session_id, 'client_id' => $client_id, 'params' => $params));
echo "Alias domain ID: $alias_domain_id\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
