<?php
/* Panel: menu pages of admin, reseller and client, client and reseller forms, login as, logout */

/* Known PHP errors of the panel log that are ISPConfig bugs: regex => reason (reported, not failing) */
function panel_known_php_errors() {
	return array();
}

/* Fails on new PHP errors in the panel log, prints the notices and the known errors */
function assert_no_panel_php_errors(TestContext $t, PanelErrorLog $log) {
	$messages = $log->newMessages();
	$errors = array();
	foreach($messages['errors'] as $error) {
		foreach(panel_known_php_errors() as $regex => $reason) {
			if(preg_match($regex, $error)) {
				echo "    known PHP error ($reason): $error\n";
				continue 2;
			}
		}
		$errors[] = $error;
	}
	$notices = array_unique($messages['notices']);
	if(getenv('ISPC_TEST_VERBOSE')) {
		foreach($notices as $notice) echo "    PHP notice: $notice\n";
	} elseif($notices) {
		echo '    '.count($notices)." different PHP warnings/notices in the panel log (ISPC_TEST_VERBOSE=1 lists them)\n";
	}
	if($errors) $t->fail("PHP errors in the panel log:\n".implode("\n", array_unique($errors)));
}

/* What is wrong with a loaded panel page, '' when nothing */
function panel_page_problem(PanelResponse $r) {
	if($r->status != 200) return 'HTTP '.$r->status.($r->location() ? ' to '.$r->location() : '');
	if($r->phpErrors()) return implode('; ', $r->phpErrors());
	// the error page of $app->error() and the error box of forms
	if($r->formErrors() !== '') return 'error: '.$r->formErrors();
	if(preg_match('/^(HEADER|LOGIN|URL)_REDIRECT:.*/', trim($r->body), $m)) return $m[0];
	return '';
}

/*
 * Loads the start page and every side menu entry of each module of the top menu as the browser does
 * (capp.php selects the module, nav.php?nav=side returns its menu). Returns array(number of pages, failures).
 */
function panel_crawl(PanelClient $panel, $start_module) {
	$top = $panel->get('nav.php', array('nav' => 'top'));
	// the active module (the start module after the login) has no data-capp link
	preg_match_all('/data-capp="([a-z]+)"/', $top->body, $m);
	$done = array();
	$failures = array();
	foreach(array_unique(array_merge(array($start_module), $m[1])) as $module) {
		$r = $panel->get('capp.php', array('mod' => $module));
		if(!preg_match('/^HEADER_REDIRECT:(\S+)/', trim($r->body), $start)) {
			$failures[] = "capp.php?mod=$module: ".substr(trim(strip_tags($r->body)), 0, 200);
			continue;
		}
		$side = $panel->get('nav.php', array('nav' => 'side'));
		preg_match_all('/data-load-content="([^"]+)"/', $side->body, $links);
		foreach(array_merge(array($start[1]), array_map('html_entity_decode', $links[1])) as $page) {
			if(isset($done[$page])) continue;
			$done[$page] = true;
			$problem = panel_page_problem($panel->get($page));
			if($problem !== '') $failures[] = "$page ($module): $problem";
		}
	}
	return array(count($done), $failures);
}

function assert_panel_crawl(TestContext $t, PanelClient $panel, $username) {
	$log = new PanelErrorLog();
	$start_module = $t->sqlValue('SELECT startmodule FROM sys_user WHERE username = ?', $username);
	list($count, $failures) = panel_crawl($panel, $start_module);
	if($failures) $t->fail("pages with errors of $username:\n".implode("\n", $failures));
	$t->assertTrue($count >= 5, "menu pages found for $username ($count)");
	assert_no_panel_php_errors($t, $log);
}

/* Logged in user of a panel session (logout button of the main page), null when not logged in */
function panel_user(PanelClient $panel) {
	$r = $panel->get('index.php');
	if($r->status != 200 || !preg_match('/id=\'logout-button\'[^>]*>(.*?)<\/button>/s', $r->body, $m)) return null;
	$words = preg_split('/\s+/', trim(strip_tags($m[1])));
	return end($words);
}

/* Creates a client or reseller ($form) with the panel form, deleted after the test. Returns the client record incl. the password */
function panel_add_client(TestContext $t, PanelClient $panel, $form, $fields = array()) {
	$username = $t->uid($form == 'reseller' ? 'r' : 'c').substr(bin2hex(random_bytes(2)), 0, 3);
	$password = 'Panel-'.bin2hex(random_bytes(6)).'A1';
	$r = $panel->submitForm("client/{$form}_edit.php", 0, array_merge(array(
		'company_name' => 'Test', 'contact_name' => 'Test '.$username, 'email' => $username.'@example.com',
		'username' => $username, 'password' => $password, 'repeat_password' => $password,
	), $fields));
	$client = $t->sqlRow('SELECT * FROM client WHERE username = ?', $username);
	if($client) {
		$client_id = (int)$client['client_id'];
		$t->cleanup(function () use ($t, $client_id) {
			if($t->sqlValue('SELECT client_id FROM client WHERE client_id = ?', $client_id)) {
				$t->api()->call('client_delete_everything', array('client_id' => $client_id));
			}
		});
	}
	$t->assertEquals('', $r->formErrors(), "$form form saved without errors");
	$t->assertEquals(302, $r->status, "$form form saved");
	if(!$client) $t->fail("$form $username not in the client table");
	$client['password'] = $password;
	return $client;
}

/* Deletes a client through the delete link of the client list and the confirmation page client_del.php */
function panel_delete_client(TestContext $t, PanelClient $panel, $client) {
	$confirm = $panel->deleteFromList('client/client_list.php?search_username='.urlencode($client['username']), 'client/client_del.php', $client['client_id']);
	$t->assertEquals(200, $confirm->status, 'delete confirmation page');
	$t->assertEquals('', panel_page_problem($confirm), 'delete confirmation page without errors');
	$fields = PanelClient::formFields($confirm->body);
	$t->assertTrue(isset($fields['_csrf_id']), 'confirmation page has a CSRF token');
	$fields['confirm'] = 'yes';
	return $panel->post('client/client_del.php', $fields);
}

// ---- page crawl ----------------------------------------------------------------------------

test('admin: all menu pages load without errors', function (TestContext $t) {
	assert_panel_crawl($t, $t->panel(), test_config('ISPC_ADMIN_USER'));
});

test('reseller: all menu pages load without errors', function (TestContext $t) {
	$reseller = panel_add_client($t, $t->panel(), 'reseller');
	assert_panel_crawl($t, $t->panel($reseller['username'], $reseller['password']), $reseller['username']);
});

test('client: all menu pages load without errors', function (TestContext $t) {
	$client = $t->createClient();
	$t->createWebsite($client);
	assert_panel_crawl($t, $t->panel($client['username'], $client['password']), $client['username']);
});

// ---- clients and resellers -----------------------------------------------------------------

test('admin creates a reseller and a client in the panel, both can log in', function (TestContext $t) {
	$admin = $t->panel();
	$reseller = panel_add_client($t, $admin, 'reseller');
	$client = panel_add_client($t, $admin, 'client');
	$t->assertTrue((int)$reseller['limit_client'] != 0, 'reseller may have clients');
	$t->assertEquals(0, (int)$client['parent_client_id'], 'client of the admin');
	$t->assertContains('client', $t->sqlValue('SELECT modules FROM sys_user WHERE client_id = ?', $reseller['client_id']), 'reseller has the client module');
	foreach(array($reseller, $client) as $c) {
		$t->assertEquals($c['username'], panel_user($t->panel($c['username'], $c['password'])), $c['username'].' logged in');
	}
});

test('reseller creates a client in the panel, the client can log in', function (TestContext $t) {
	$reseller = panel_add_client($t, $t->panel(), 'reseller');
	$client = panel_add_client($t, $t->panel($reseller['username'], $reseller['password']), 'client');
	$t->assertEquals($reseller['client_id'], $client['parent_client_id'], 'client belongs to the reseller');
	$t->assertEquals($client['username'], panel_user($t->panel($client['username'], $client['password'])), 'client logged in');
});

test('admin deletes a client and a reseller through the lists', function (TestContext $t) {
	$admin = $t->panel();
	$reseller = panel_add_client($t, $admin, 'reseller');
	$client = panel_add_client($t, $admin, 'client');

	$r = panel_delete_client($t, $admin, $client);
	$t->assertEquals(302, $r->status, 'client deleted: '.panel_page_problem($r));
	$t->assertEquals(null, $t->sqlValue('SELECT client_id FROM client WHERE client_id = ?', $client['client_id']), 'client record deleted');
	$t->assertEquals(null, $t->sqlValue('SELECT userid FROM sys_user WHERE username = ?', $client['username']), 'login of the client deleted');

	$r = $admin->deleteFromList('client/reseller_list.php?search_username='.urlencode($reseller['username']), 'client/reseller_del.php', $reseller['client_id']);
	$t->assertEquals(302, $r->status, 'reseller deleted: '.panel_page_problem($r));
	$t->assertEquals(null, $t->sqlValue('SELECT client_id FROM client WHERE client_id = ?', $reseller['client_id']), 'reseller record deleted');
	$t->assertEquals(null, $t->sqlValue('SELECT userid FROM sys_user WHERE username = ?', $reseller['username']), 'login of the reseller deleted');
});

test('client form with an invalid email address is refused', function (TestContext $t) {
	$username = $t->uid('c').'inv';
	$password = 'Panel-'.bin2hex(random_bytes(6)).'A1';
	$r = $t->panel()->submitForm('client/client_edit.php', 0, array(
		'company_name' => 'Test', 'contact_name' => 'Test', 'email' => 'not-an-email@',
		'username' => $username, 'password' => $password, 'repeat_password' => $password,
	));
	$t->cleanup(function () use ($t, $username) {
		// only when the form saved it anyway
		$id = $t->sqlValue('SELECT client_id FROM client WHERE username = ?', $username);
		if($id) $t->api()->call('client_delete_everything', array('client_id' => $id));
	});
	$t->assertEquals(200, $r->status, 'form shown again');
	$t->assertTrue($r->formErrors() !== '', 'form shows an error');
	$t->assertEquals(null, $t->sqlValue('SELECT client_id FROM client WHERE username = ?', $username), 'no client saved');
	$t->assertEquals(null, $t->sqlValue('SELECT userid FROM sys_user WHERE username = ?', $username), 'no login saved');
});

// ---- sessions ------------------------------------------------------------------------------

test('admin logs in as a client and switches back', function (TestContext $t) {
	$client = $t->createClient();
	$panel = $t->panel();
	$list = $panel->get('client/client_list.php', array('search_username' => $client['username']));
	$t->assertContains('login/login_as.php?cid='.$client['client_id'], $list->body, 'client list has the login as button');
	$panel->loginAs($client['client_id']);
	$t->assertEquals($client['username'], panel_user($panel), 'logged in as the client');
	$t->assertEquals(302, $panel->get('client/client_list.php')->status, 'client module not available as the client');
	$panel->switchBack();
	$t->assertEquals(test_config('ISPC_ADMIN_USER'), panel_user($panel), 'admin again');
	$t->assertEquals('', panel_page_problem($panel->get('client/client_list.php')), 'client list as admin');
});

test('client sees only its own websites', function (TestContext $t) {
	$a = $t->createClient();
	$b = $t->createClient();
	$web_a = $t->createWebsite($a);
	$web_b = $t->createWebsite($b);
	$r = $t->panel($a['username'], $a['password'])->get('sites/web_vhost_domain_list.php', array('type' => 'domain'));
	$t->assertEquals('', panel_page_problem($r), 'website list loads');
	$t->assertContains($web_a['domain'], $r->body, 'own website listed');
	$t->assertNotContains($web_b['domain'], $r->body, 'website of the other client not listed');
});

test('datalog entries of a panel session share one log ID', function (TestContext $t) {
	$client = $t->createClient();
	$log_ids = array();
	foreach(array('first', 'second') as $login) {
		$panel = $t->panel();
		foreach(array('A', 'B') as $change) {
			$r = $panel->submitForm('client/client_edit.php', $client['client_id'], array('contact_name' => "Test $login $change"), 'address');
			$t->assertEquals(302, $r->status, 'client saved: '.$r->formErrors());
			$log_ids[$login][] = $t->sqlValue("SELECT session_id FROM sys_datalog WHERE dbtable = 'client' AND dbidx = ? ORDER BY datalog_id DESC LIMIT 1", 'client_id:'.$client['client_id']);
		}
	}
	$t->assertTrue(strlen((string)$log_ids['first'][0]) == 32, 'log ID in the datalog');
	$t->assertEquals($log_ids['first'][0], $log_ids['first'][1], 'same log ID within one session');
	$t->assertEquals($log_ids['second'][0], $log_ids['second'][1], 'same log ID within the second session');
	$t->assertTrue($log_ids['first'][0] != $log_ids['second'][0], 'another log ID for another login');
});

test('admin undoes a client change in the data log history', function (TestContext $t) {
	$client = $t->createClient();
	$panel = $t->panel();
	foreach(array('Before undo', 'After undo') as $name) {
		$r = $panel->submitForm('client/client_edit.php', $client['client_id'], array('contact_name' => $name), 'address');
		$t->assertEquals(302, $r->status, 'client saved: '.$r->formErrors());
	}
	$id = $t->sqlValue("SELECT datalog_id FROM sys_datalog WHERE dbtable = 'client' AND dbidx = ? ORDER BY datalog_id DESC LIMIT 1", 'client_id:'.$client['client_id']);
	$view = $panel->get('monitor/dataloghistory_view.php', array('id' => $id));
	$t->assertContains('After undo', $view->body, 'change shown in the history');
	$t->assertTrue((bool)preg_match("/monitor\/dataloghistory_undo\.php\?([^']+)'/", $view->body, $m), 'undo link');
	parse_str(html_entity_decode($m[1]), $query);
	$t->assertContains('Undo successful', $panel->get('monitor/dataloghistory_undo.php', $query)->body, 'undo done');
	$t->assertEquals('Before undo', $t->sqlValue('SELECT contact_name FROM client WHERE client_id = ?', $client['client_id']), 'old value restored');
});

test('logout ends the session', function (TestContext $t) {
	$panel = $t->panel();
	$t->assertEquals(test_config('ISPC_ADMIN_USER'), panel_user($panel), 'logged in');
	$panel->logout();
	$t->assertEquals(null, panel_user($panel), 'main page shows no user');
	$r = $panel->get('dashboard/dashboard.php');
	$t->assertTrue($r->status != 200, 'dashboard not loaded after the logout (HTTP '.$r->status.')');
});

test('remote user pages show a notice when the remote API is disabled', function (TestContext $t) {
	$file = test_config('ISPC_DIR').'/security/security_settings.ini';
	$t->shOk('cp -p '.escapeshellarg($file).' '.escapeshellarg($file.'.bak-remote-api'));
	$t->cleanup(function () use ($t, $file) {
		$t->shOk('mv '.escapeshellarg($file.'.bak-remote-api').' '.escapeshellarg($file));
	});
	$panel = $t->panel();
	foreach(array('yes' => false, 'no' => true) as $value => $shown) {
		$t->shOk('sed -i '.escapeshellarg('s/^remote_api_allowed=.*/remote_api_allowed='.$value.'/').' '.escapeshellarg($file));
		foreach(array('admin/remote_user_list.php', 'admin/remote_user_edit.php') as $page) {
			$r = $panel->get($page);
			$t->assertEquals(200, $r->status, $page);
			$t->assertEquals($shown, strpos($r->body, 'set remote_api_allowed=yes in the file /usr/local/ispconfig/security/security_settings.ini') !== false, $page.' with remote_api_allowed='.$value);
		}
	}
});

/* A CLI process that opens the panel session $id through the session handler of the panel, sets $key
   (or prints the session keys with $key "-"), waits $wait seconds and closes the session; the file <script>.<key>
   shows that the session is open */
function panel_session_script(TestContext $t) {
	$script = '/tmp/panel_session_'.$t->uid('ps').'.php';
	file_put_contents($script, '<?php
list(, $id, $key, $wait) = $argv;
require "'.test_config('ISPC_DIR').'/interface/lib/config.inc.php";
$conf["start_session"] = false;
require "'.test_config('ISPC_DIR').'/interface/lib/app.inc.php";
$app->uses("session");
session_set_save_handler(array($app->session, "open"), array($app->session, "close"), array($app->session, "read"),
	array($app->session, "write"), array($app->session, "destroy"), array($app->session, "gc"));
session_id($id);
session_start();
touch(__FILE__.".".$key);
if($key == "-") echo implode(",", array_keys($_SESSION));
else $_SESSION[$key] = 1;
sleep((int)$wait);
session_write_close();
');
	$t->cleanup(function () use ($script) {
		array_map('unlink', glob($script.'*'));
	});
	return $script;
}

/* Shell command that waits until the process of panel_session_script() with $key has opened the session */
function panel_session_wait($script, $key) {
	return 'for i in $(seq 100); do [ -f '.escapeshellarg($script.'.'.$key).' ] && break; sleep 0.1; done';
}

test('two requests of one panel session at the same time keep both changes', function (TestContext $t) {
	$script = panel_session_script($t);
	$id = bin2hex(random_bytes(32));
	$t->cleanup(function () use ($t, $id) {
		$t->sql('DELETE FROM sys_session WHERE session_id = ?', hash('sha256', $id));
	});
	$run = 'php -q -d log_errors=0 -d display_errors=0 '.escapeshellarg($script).' '.$id.' ';
	$t->shOk($run.'first 0');
	// the slow request reads first and writes last, the fast one runs in between
	$t->shOk('('.$run.'slow 2 &) ; '.panel_session_wait($script, 'slow').'; '.$run.'fast 0; sleep 2');
	$t->assertEquals('first,slow,fast', trim($t->shOk($run.'- 0')), 'changes of both requests kept');
});

test('a panel request waits at most 10 seconds for another request of the same session', function (TestContext $t) {
	$script = panel_session_script($t);
	$id = bin2hex(random_bytes(32));
	$t->cleanup(function () use ($t, $id) {
		$t->sql('DELETE FROM sys_session WHERE session_id = ?', hash('sha256', $id));
	});
	$run = 'php -q -d log_errors=0 -d display_errors=0 '.escapeshellarg($script).' '.$id.' ';
	$t->shOk($run.'first 0');
	$t->shOk('('.$run.'slow 14 >/dev/null 2>&1 &) ; '.panel_session_wait($script, 'slow'));
	$start = microtime(true);
	$t->shOk($run.'fast 0');
	$waited = microtime(true) - $start;
	$t->assertTrue($waited > 8 && $waited < 13, 'waited about 10 seconds ('.round($waited, 1).' s)');
	$t->shOk('sleep 4');
});

test('the newest 200 CSRF tokens of a session stay valid for a day', function (TestContext $t) {
	$script = '/tmp/csrf_tokens_'.$t->uid('ct').'.php';
	file_put_contents($script, '<?php
require "'.test_config('ISPC_DIR').'/interface/lib/config.inc.php";
$conf["start_session"] = false;
require "'.test_config('ISPC_DIR').'/interface/lib/app.inc.php";
$app->uses("auth");
$_SESSION = array();
$first = $app->auth->csrf_token_get("test");
for($i = 0; $i < 200; $i++) $last = $app->auth->csrf_token_get("test");
echo count($_SESSION["_csrf"]), " ", count($_SESSION["_csrf_timeout"]), " ", isset($_SESSION["_csrf"][$first["csrf_id"]]) ? "first" : "-", " ",
	isset($_SESSION["_csrf"][$last["csrf_id"]]) ? "last" : "-", " ", $_SESSION["_csrf_timeout"][$last["csrf_id"]] - time();
');
	$t->cleanup(function () use ($script) {
		@unlink($script);
	});
	$out = explode(' ', trim($t->shOk('php -q -d log_errors=0 -d display_errors=0 '.escapeshellarg($script))));
	$t->assertEquals(array('200', '200', '-', 'last'), array_slice($out, 0, 4), 'newest 200 kept, the oldest dropped');
	$t->assertTrue($out[4] >= 86390, 'token valid for a day');
});
