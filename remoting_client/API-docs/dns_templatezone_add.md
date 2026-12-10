# dns_templatezone_add

Creates a primary DNS zone with the records of a DNS template, like the DNS wizard of the panel.

## Parameters

- `session_id`: the session ID returned by login
- `client_id`: the ID of the client that owns the zone (0: the admin)
- `template_id`: the ID of the DNS template (1: the default template; dns_templatezone_get_all lists them)
- `domain`: the zone name, without the trailing dot
- `ip`: the IPv4 address for the A records of the template
- `ns1`: the first name server, without the trailing dot
- `ns2`: the second name server, without the trailing dot
- `email`: the e-mail address of the zone admin
- `ipv6`: the IPv6 address for templates with the IPV6 field (optional, default empty)

## Returns

True when the zone was created; errors of the template are returned as dns_wizard_error.

## Notes

The zone is created on the client's default DNS server when it is one of the client's DNS servers, otherwise on the default DNS server of the system. A zone that exists already is refused.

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
	$domain = 'example.org';
	$ip = '192.0.2.10';
	$ns1 = 'ns1.example.com';
	$ns2 = 'ns2.example.com';
	$email = 'hostmaster@example.org';
	$ipv6 = '2001:db8::10';

	$zone_created = $client->dns_templatezone_add($session_id, $client_id, $template_id, $domain, $ip, $ns1, $ns2, $email, $ipv6);
	echo "Zone created: " . ($zone_created ? 'yes' : 'no') . "\n";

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
$domain = 'example.org';
$ip = '192.0.2.10';
$ns1 = 'ns1.example.com';
$ns2 = 'ns2.example.com';
$email = 'hostmaster@example.org';
$ipv6 = '2001:db8::10';

$zone_created = remote_call('dns_templatezone_add', array('session_id' => $session_id, 'client_id' => $client_id, 'template_id' => $template_id, 'domain' => $domain, 'ip' => $ip, 'ns1' => $ns1, 'ns2' => $ns2, 'email' => $email, 'ipv6' => $ipv6));
echo "Zone created: " . ($zone_created ? 'yes' : 'no') . "\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
```

[All functions](README.md)
