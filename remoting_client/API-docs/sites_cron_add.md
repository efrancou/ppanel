# sites_cron_add

Adds a cron job to a website.

## Parameters

- `session_id`: the session ID returned by login
- `client_id`: the ID of the client that owns the cron job (the client of the website)
- `params`: the fields of the cron job: - server_id: the server of the website - parent_domain_id: the ID of the website - run_min, run_hour, run_mday, run_month, run_wday: the schedule in crontab format ('*', numbers, lists, ranges and steps such as '0-30/10'); run_month also accepts '@reboot' - type: 'url' (the server calls the URL), 'chrooted' (command in the jailkit chroot of the website) or 'full' (command without chroot) - command: the URL (type 'url', http or https) or the shell command; {DOMAIN} is replaced with the domain of the website - log: 'y' logs the output of the job - active: 'y' or 'n'

## Returns

The ID of the new cron job.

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
		'parent_domain_id' => 1,
		'run_min' => '30',
		'run_hour' => '3',
		'run_mday' => '*',
		'run_month' => '*',
		'run_wday' => '*',
		'type' => 'url', // 'url', 'chrooted' or 'full'
		'command' => 'https://www.example.com/cron.php',
		'log' => 'n',
		'active' => 'y'
	);

	$cron_id = $client->sites_cron_add($session_id, $client_id, $params);
	echo "Cron job ID: $cron_id\n";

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
	'parent_domain_id' => 1,
	'run_min' => '30',
	'run_hour' => '3',
	'run_mday' => '*',
	'run_month' => '*',
	'run_wday' => '*',
	'type' => 'url', // 'url', 'chrooted' or 'full'
	'command' => 'https://www.example.com/cron.php',
	'log' => 'n',
	'active' => 'y'
);

$cron_id = remote_call('sites_cron_add', array('session_id' => $session_id, 'client_id' => $client_id, 'params' => $params));
echo "Cron job ID: $cron_id\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
