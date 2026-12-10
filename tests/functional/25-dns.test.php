<?php
/* DNS: zones and records through the remote API and the panel, written by server.sh to BIND */

/* A primary zone of a new client through the API with an NS and an A record for the NS. Returns array(client, origin without dot, zone id) */
function dns_zone(TestContext $t) {
	$client = $t->createClient();
	$origin = $t->uid('z').'.test';
	$zone_id = (int)$t->api()->call('dns_zone_add', array('client_id' => $client['client_id'], 'params' => array(
		'server_id' => (int)$client['default_dnsserver'], 'origin' => $origin.'.', 'ns' => 'ns1.'.$origin.'.', 'mbox' => 'hostmaster.'.$origin.'.',
		'serial' => date('Ymd').'01', 'refresh' => 7200, 'retry' => 540, 'expire' => 604800, 'minimum' => 3600, 'ttl' => 3600,
		'active' => 'y', 'xfer' => '', 'also_notify' => '', 'update_acl' => '',
	)));
	dns_record($t, $client, $zone_id, 'ns', $origin.'.', 'ns1.'.$origin.'.');
	dns_record($t, $client, $zone_id, 'a', 'ns1', '192.0.2.1');
	return array($client, $origin, $zone_id);
}

/* Adds a record with dns_<type>_add (incl. serial update), returns its id */
function dns_record(TestContext $t, $client, $zone_id, $type, $name, $data, $aux = 0) {
	return (int)$t->api()->call('dns_'.$type.'_add', array('client_id' => $client['client_id'], 'params' => array(
		'server_id' => (int)$client['default_dnsserver'], 'zone' => $zone_id, 'name' => $name, 'type' => $type, 'data' => $data,
		'aux' => $aux, 'ttl' => 3600, 'active' => 'y', 'stamp' => date('Y-m-d H:i:s'), 'serial' => 1,
	), 'update_serial' => true));
}

/* Polls BIND until "dig +short" answers $expected (a reload of named is asynchronous), returns the last answer */
function dns_dig(TestContext $t, $name, $type, $expected, $timeout = 15) {
	$end = microtime(true) + $timeout;
	do {
		list(, $answer) = $t->sh('dig @127.0.0.1 +short +norecurse +time=2 +tries=1 '.escapeshellarg($name).' '.escapeshellarg($type));
		$answer = trim($answer);
		if($answer === $expected) return $answer;
		usleep(300000);
	} while(microtime(true) < $end);
	return $answer;
}

test('zone with records through the API is served by BIND', function (TestContext $t) {
	list($client, $origin, $zone_id) = dns_zone($t);
	dns_record($t, $client, $zone_id, 'a', 'www', '192.0.2.10');
	dns_record($t, $client, $zone_id, 'aaaa', 'www', '2001:db8::10');
	dns_record($t, $client, $zone_id, 'a', 'mail', '192.0.2.25');
	dns_record($t, $client, $zone_id, 'mx', $origin.'.', 'mail.'.$origin.'.', 10);
	dns_record($t, $client, $zone_id, 'txt', $origin.'.', 'v=spf1 mx -all');
	dns_record($t, $client, $zone_id, 'cname', 'ftp', 'www.'.$origin.'.');
	$t->processDatalog();

	$file = '/etc/bind/pri.'.$origin;
	$t->shOk('named-checkzone '.escapeshellarg($origin).' '.escapeshellarg($file));
	$t->assertContains('"'.$file.'"', file_get_contents('/etc/bind/named.conf.local'), 'zone in named.conf.local');

	$t->assertEquals('192.0.2.10', dns_dig($t, 'www.'.$origin, 'A', '192.0.2.10'), 'A record');
	$t->assertEquals('2001:db8::10', dns_dig($t, 'www.'.$origin, 'AAAA', '2001:db8::10'), 'AAAA record');
	$t->assertEquals('10 mail.'.$origin.'.', dns_dig($t, $origin, 'MX', '10 mail.'.$origin.'.'), 'MX record');
	$t->assertEquals('"v=spf1 mx -all"', dns_dig($t, $origin, 'TXT', '"v=spf1 mx -all"'), 'TXT record');
	$t->assertEquals('www.'.$origin.'.', dns_dig($t, 'ftp.'.$origin, 'CNAME', 'www.'.$origin.'.'), 'CNAME record');
	$t->assertEquals('ns1.'.$origin.'.', dns_dig($t, $origin, 'NS', 'ns1.'.$origin.'.'), 'NS record');
});

test('record update and delete through the API take effect in BIND', function (TestContext $t) {
	list($client, $origin, $zone_id) = dns_zone($t);
	$a_id = dns_record($t, $client, $zone_id, 'a', 'host', '192.0.2.20');
	$txt_id = dns_record($t, $client, $zone_id, 'txt', 'info', 'first');
	$t->processDatalog();
	$t->assertEquals('192.0.2.20', dns_dig($t, 'host.'.$origin, 'A', '192.0.2.20'), 'A record before the update');
	$serial = (int)$t->sqlValue('SELECT serial FROM dns_soa WHERE id = ?', $zone_id);

	$t->api()->call('dns_a_update', array('client_id' => $client['client_id'], 'primary_id' => $a_id, 'params' => array('zone' => $zone_id, 'data' => '192.0.2.21'), 'update_serial' => true));
	$t->api()->call('dns_txt_delete', array('primary_id' => $txt_id, 'update_serial' => true));
	$t->processDatalog();

	$t->assertTrue((int)$t->sqlValue('SELECT serial FROM dns_soa WHERE id = ?', $zone_id) > $serial, 'serial increased');
	$t->assertEquals('192.0.2.21', dns_dig($t, 'host.'.$origin, 'A', '192.0.2.21'), 'A record after the update');
	$t->assertEquals('', dns_dig($t, 'info.'.$origin, 'TXT', ''), 'deleted TXT record');
	$t->assertNotContains('"first"', file_get_contents('/etc/bind/pri.'.$origin), 'deleted TXT record in the zone file');
});

test('zone delete through the API removes it from BIND', function (TestContext $t) {
	list($client, $origin, $zone_id) = dns_zone($t);
	$t->processDatalog();
	$t->assertContains('pri.'.$origin.'"', file_get_contents('/etc/bind/named.conf.local'), 'zone in named.conf.local');
	$t->assertEquals('ns1.'.$origin.'.', dns_dig($t, $origin, 'NS', 'ns1.'.$origin.'.'), 'zone served');

	$t->api()->call('dns_zone_delete', array('primary_id' => $zone_id));
	$t->processDatalog();

	$t->assertNotContains('pri.'.$origin.'"', file_get_contents('/etc/bind/named.conf.local'), 'zone removed from named.conf.local');
	$t->assertFalse(file_exists('/etc/bind/pri.'.$origin), 'zone file removed');
	$t->assertEquals('', dns_dig($t, $origin, 'NS', ''), 'zone no longer served');
});

test('admin creates a zone with the DNS wizard of the panel', function (TestContext $t) {
	$client = $t->createClient();
	$domain = $t->uid('z').'w.test';
	$panel = $t->panel();
	$page = $panel->get('dns/dns_wizard.php');
	$t->assertEquals(200, $page->status, 'wizard loads');
	$form = PanelClient::formFields($page->body);
	// in-zone name servers with A records of the template, out-of-zone names would need lookups
	$r = $panel->post('dns/dns_wizard.php', array_merge($form, array(
		'template_id' => 1, 'server_id' => (int)$client['default_dnsserver'], 'client_group_id' => $client['sys_groupid'],
		'domain' => $domain, 'ip' => '192.0.2.30', 'ipv6' => '', 'ns1' => 'mail.'.$domain, 'ns2' => 'www.'.$domain,
		'email' => 'hostmaster@'.$domain, 'create' => 1,
	)));
	$t->assertEquals(302, $r->status, 'wizard saved: '.substr(trim(strip_tags($r->body)), 0, 300));
	$zone = $t->sqlRow('SELECT * FROM dns_soa WHERE origin = ?', $domain.'.');
	$t->assertTrue(is_array($zone), 'zone record');
	$t->assertEquals($client['sys_groupid'], $zone['sys_groupid'], 'zone belongs to the client');
	$t->processDatalog();

	$t->shOk('named-checkzone '.escapeshellarg($domain).' '.escapeshellarg('/etc/bind/pri.'.$domain));
	$t->assertEquals('192.0.2.30', dns_dig($t, 'www.'.$domain, 'A', '192.0.2.30'), 'A record of the template');
	$t->assertEquals('10 mail.'.$domain.'.', dns_dig($t, $domain, 'MX', '10 mail.'.$domain.'.'), 'MX record of the template');
	$t->assertEquals('"v=spf1 mx a ~all"', dns_dig($t, $domain, 'TXT', '"v=spf1 mx a ~all"'), 'TXT record of the template');
});
