<?php
/* Basic checks of a working ISPConfig server: panel, remote API, server.sh */

test('admin can log in to the panel', function (TestContext $t) {
	$panel = $t->panel();
	$r = $panel->get('dashboard/dashboard.php');
	$t->assertEquals(200, $r->status, 'dashboard loads');
	$t->assertContains('admin', $r->body, 'dashboard shows the user');
	$t->assertEquals(array(), $r->phpErrors(), 'no PHP errors on the dashboard');
});

test('wrong password is refused', function (TestContext $t) {
	// failed logins count towards the login lock of this IP
	$t->cleanup(function () use ($t) {
		$t->sql("DELETE FROM attempts_login WHERE ip IN ('127.0.0.1', '::1')");
	});
	try {
		$t->panel(test_config('ISPC_ADMIN_USER'), 'wrong-'.$t->uid());
	} catch(PanelError $e) {
		return;
	}
	$t->fail('login with a wrong password succeeded');
});

test('client created by the API can log in', function (TestContext $t) {
	$client = $t->createClient();
	$panel = $t->panel($client['username'], $client['password']);
	$r = $panel->get('dashboard/dashboard.php');
	$t->assertEquals(200, $r->status, 'client dashboard loads');
});

test('website is written by server.sh and served', function (TestContext $t) {
	$client = $t->createClient();
	$web = $t->createWebsite($client);
	$t->processDatalog();
	$t->shOk('test -f /etc/apache2/sites-enabled/100-'.escapeshellarg($web['domain']).'.vhost || test -f /etc/nginx/sites-enabled/100-'.escapeshellarg($web['domain']).'.vhost');
	$t->shOk('test -d '.escapeshellarg($web['document_root'].'/web'));
	$body = $t->shOk('curl -s -H '.escapeshellarg('Host: '.$web['domain']).' http://127.0.0.1/');
	$t->assertContains('<html', strtolower($body), 'default page of the website');
});
