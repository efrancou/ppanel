<?php
/*
 * Runs the remote API examples of remoting_client/examples against this server: every SOAP example and every JSON
 * example once. The adds run first (in the order of the records they need), then the other functions, then the
 * deletes. The examples use the name "example" and the IDs 1; the test replaces them with a unique name and the
 * IDs of the records the examples added before.
 */

define('EXAMPLES_DIR', dirname(__DIR__, 2).'/remoting_client/examples');

//* functions (or name prefixes) whose example can not run on the test server, with the reason
function examples_skipped() {
	$skipped = array(
		'openvz_' => 'needs an OpenVZ server',
		'sites_aps_' => 'needs APS packages',
		'mail_user_backup' => 'needs a backup', 'sites_web_domain_backup' => 'needs a backup',
		'client_template_additional_add' => 'needs an additional client template',
		'client_template_additional_delete' => 'needs an additional client template'
	);
	// the panel offers WebDAV users only on Apache servers
	if(is_dir('/etc/nginx/sites-available')) $skipped['sites_webdav_user_'] = 'needs an Apache server';
	return $skipped;
}

function examples_is_skipped($function) {
	foreach(examples_skipped() as $prefix => $reason) {
		if($function == $prefix || (substr($prefix, -1) == '_' && strpos($function, $prefix) === 0)) return true;
	}
	return false;
}

//* the order of the adds: a record comes after the records it refers to; other families follow in name order
function examples_add_order() {
	return array(
		'client', 'domains_domain', 'sites_web_domain', 'sites_web_vhost_subdomain', 'sites_web_vhost_aliasdomain',
		'sites_web_subdomain', 'sites_web_aliasdomain', 'sites_web_folder', 'sites_web_folder_user', 'sites_webdav_user',
		'sites_ftp_user', 'sites_shell_user', 'sites_cron', 'sites_database_user', 'sites_database',
		'mail_domain', 'mail_user', 'mail_user_filter', 'mail_alias', 'mail_forward', 'mail_catchall', 'mail_aliasdomain',
		'mail_spamfilter_user', 'mail_spamfilter_whitelist', 'mail_spamfilter_blacklist',
		'dns_zone'
	);
}

//* the record a parameter refers to: parameter name => family of the add example that created it
function examples_references($function) {
	$refs = array(
		'client_id' => 'client', 'parent_domain_id' => 'sites_web_domain', 'zone' => 'dns_zone', 'zone_id' => 'dns_zone',
		'mailuser_id' => 'mail_user', 'web_folder_id' => 'sites_web_folder', 'database_user_id' => 'sites_database_user',
		'database_ro_user_id' => 'sites_database_user', 'rid' => 'mail_spamfilter_user', 'cron_id' => 'sites_cron',
		'ip_id' => 'server_ip', 'site_id' => 'sites_web_domain', 'index_value' => 'sites_web_domain',
		'group_id' => 'client_group', 'sys_userid' => 'client_user', 'assigned_template_id' => 'client_template_additional'
	);
	if(strpos($function, 'mail_') === 0) $refs['domain_id'] = 'mail_domain';
	if(strpos($function, 'sites_') === 0) $refs['domain_id'] = 'sites_web_domain';
	if($function == 'mail_user_backup_list') $refs['primary_id'] = 'mail_domain';
	// client_delete gets a client of its own, client_delete_everything deletes the records of the examples
	if($function == 'client_delete') $refs['client_id'] = 'client_spare';
	return $refs;
}

//* IDs an example may keep: records that exist on every server (server 1, the default DNS template, ...)
function examples_fixed_ids() {
	return array('server_id', 'template_id', 'datalog_id', 'server_php_id', 'policy_id');
}

//* family of a function: the name without the action (sites_web_domain_add => sites_web_domain)
function examples_family($function) {
	return preg_replace('/_(add|get|update|delete|set_\w+|get_by_\w+|get_all\w*)$/', '', $function);
}

//* the functions with an example, in the order they run
function examples_functions() {
	$all = array();
	foreach(glob(EXAMPLES_DIR.'/*.php') as $file) {
		if(preg_match('~^<\?php\s*/\*\*\s*\*\s*(\w+)~', file_get_contents($file), $m)) $all[] = $m[1];
	}
	sort($all);
	$order = array_flip(examples_add_order());
	$adds = array_filter($all, function ($f) { return substr($f, -4) == '_add'; });
	usort($adds, function ($a, $b) use ($order) {
		$fa = examples_family($a);
		$fb = examples_family($b);
		$oa = isset($order[$fa]) ? $order[$fa] : 1000;
		$ob = isset($order[$fb]) ? $order[$fb] : 1000;
		return $oa == $ob ? strcmp($a, $b) : $oa - $ob;
	});
	$deletes = array_reverse(array_values(array_filter($all, function ($f) { return substr($f, -7) == '_delete' || $f == 'client_delete_everything'; })));
	// the deletes run in the reverse order of the adds
	$add_rank = array_flip(array_map('examples_family', $adds));
	usort($deletes, function ($a, $b) use ($add_rank) {
		$ra = isset($add_rank[examples_family($a)]) ? $add_rank[examples_family($a)] : -1;
		$rb = isset($add_rank[examples_family($b)]) ? $add_rank[examples_family($b)] : -1;
		return $rb - $ra;
	});
	$others = array_values(array_diff($all, $adds, $deletes));
	return array_merge(array_values($adds), $others, $deletes);
}

//* the lines of the parameter block of an example, empty for a function without parameters
function examples_param_block($code) {
	return preg_match('~//\* Set the function parameters\.\n(.*?)\n\s*\n~s', str_replace("\r", '', $code), $m) ? $m[1] : '';
}

//* runs all examples of one kind (soap or json), returns the failures
function examples_run(TestContext $t, $kind) {
	list($user, $password) = $t->remoteUser();
	$name = $t->uid('x');
	$dir = sys_get_temp_dir().'/'.$name;
	$t->cleanup(function () use ($t, $dir) {
		$t->sh('rm -rf '.escapeshellarg($dir));
	});
	mkdir($dir);
	//* the config of the examples with the login of the test user and the URL of this server
	$url = test_config('ISPC_URL').'/remote/';
	$values = array('username' => $user, 'password' => $password, 'verify_ssl' => false,
		'soap_location' => $url.'index.php', 'soap_uri' => $url, 'json_url' => $url.'json.php');
	$config_file = $kind == 'soap' ? 'soap_config.php' : 'json_config.php';
	$config = file_get_contents(EXAMPLES_DIR.($kind == 'soap' ? '/' : '/json/').$config_file);
	foreach($values as $key => $value) $config = preg_replace('/^\$'.$key.' = .*$/m', '$'.$key.' = '.var_export($value, true).';', $config);
	file_put_contents($dir.'/'.$config_file, $config);

	$server_name = $t->sqlValue('SELECT server_name FROM server WHERE server_id = 1');
	//* server_config_set and system_config_set change the settings of this server
	$server_config = $t->sqlValue('SELECT config FROM server WHERE server_id = 1');
	$system_config = $t->sqlValue('SELECT config FROM sys_ini WHERE sysini_id = 1');
	$t->cleanup(function () use ($t, $server_config, $system_config) {
		$t->sql('UPDATE server SET config = ? WHERE server_id = 1', $server_config);
		$t->sql('UPDATE sys_ini SET config = ? WHERE sysini_id = 1', $system_config);
	});
	$ids = array('client_spare' => (int)$t->createClient()['client_id']);
	$web_names = array();
	$failures = array();
	$ran = 0;
	$t->cleanup(function () use ($t, &$ids) {
		if(isset($ids['client'])) {
			try {
				$t->api()->call('client_delete_everything', array('client_id' => $ids['client']));
			} catch(Exception $e) {
			}
			$t->processDatalog();
		}
	});
	foreach(examples_functions() as $function) {
		if(examples_is_skipped($function)) continue;
		$source = $kind == 'soap' ? EXAMPLES_DIR.'/'.$function.'.php' : EXAMPLES_DIR.'/json/'.$function.'.php';
		if(!is_file($source)) {
			$failures[] = "$function: no $kind example";
			continue;
		}
		$code = str_replace("\r", '', file_get_contents($source));
		$block = examples_param_block($code);
		// the IDs of the records added before, the family's own record for primary_id
		$refs = examples_references($function);
		$family = examples_family($function);
		$unmapped = array();
		$new_block = preg_replace_callback('/(\$(\w+)\s*=\s*|\'(\w+)\'\s*=>\s*)(\d+)\b/', function ($m) use ($refs, $family, $ids, &$unmapped) {
			$param = $m[2] != '' ? $m[2] : $m[3];
			if($m[4] == '0') return $m[0];
			if(isset($refs[$param], $ids[$refs[$param]])) return $m[1].$ids[$refs[$param]];
			if($param == 'primary_id' && !isset($refs[$param]) && isset($ids[$family])) return $m[1].$ids[$family];
			if((isset($refs[$param]) || preg_match('/_id$/', $param)) && !in_array($param, examples_fixed_ids())) $unmapped[] = $param;
			return $m[0];
		}, $block);
		// an ID of a record the test did not add would change or delete records of the server
		if($unmapped) {
			$failures[] = "$function: no record for ".implode(', ', $unmapped);
			continue;
		}
		if($block != '') $code = str_replace($block, $new_block, $code);
		$code = str_replace('server1.example.com', $server_name, $code);
		$code = str_replace('example', $name, $code);
		$code = strtr($code, $web_names);
		file_put_contents($dir.'/'.$function.'.php', $code);
		$ran++;

		list($rc, $out) = $t->sh('cd '.escapeshellarg($dir).' && php -d display_errors=1 -d error_reporting=-1 '.escapeshellarg($function.'.php').' 2>&1');
		if($rc != 0 || strpos($out, 'Logged out') === false || preg_match('/(SOAP Error|API error|Connection error|Invalid answer|Warning|Notice|Deprecated|Fatal error)/', $out)) {
			$failures[] = "$function: ".trim(preg_replace('/^Logged in\..*\n/m', '', $out));
			continue;
		}
		if(substr($function, -4) == '_add' && preg_match_all('/: (\d+)\n/', $out, $m)) $ids[$family] = (int)end($m[1]);
		if($function == 'client_add' && isset($ids['client'])) {
			$ids['client_group'] = (int)$t->sqlValue('SELECT groupid FROM sys_group WHERE client_id = ?', $ids['client']);
			$ids['client_user'] = (int)$t->sqlValue('SELECT userid FROM sys_user WHERE client_id = ?', $ids['client']);
		}
		// user, group and folder of website 1 in the FTP and shell user examples
		if($function == 'sites_web_domain_add' && isset($ids['sites_web_domain'])) {
			$web = $t->sqlRow('SELECT system_user, system_group, document_root FROM web_domain WHERE domain_id = ?', $ids['sites_web_domain']);
			$web_names = array("'/var/www/clients/client1/web1" => "'".$web['document_root'], "'web1'" => "'".$web['system_user']."'", "'client1'" => "'".$web['system_group']."'");
		}
	}
	$t->processDatalog();
	if($ran == 0) $failures[] = 'no example ran';
	return $failures;
}

test('remote API examples: every function has a SOAP and a JSON example with the same parameters', function (TestContext $t) {
	if(!is_dir(EXAMPLES_DIR)) $t->skip('no remoting_client/examples next to the tests');
	$problems = array();
	foreach(glob(test_config('ISPC_DIR').'/interface/lib/classes/remote.d/*.inc.php') as $file) {
		preg_match_all('/public function ([a-z]\w*)\s*\(/', file_get_contents($file), $m);
		foreach($m[1] as $function) {
			$soap = EXAMPLES_DIR.'/'.$function.'.php';
			$json = EXAMPLES_DIR.'/json/'.$function.'.php';
			if(!is_file($soap) || !is_file($json)) {
				$problems[] = "$function: example missing";
				continue;
			}
			$a = examples_param_block(file_get_contents($soap));
			$b = examples_param_block(file_get_contents($json));
			if(preg_replace('/^\t/m', '', $a) !== $b) $problems[] = "$function: parameter blocks differ";
		}
	}
	$t->assertEquals('', implode("\n", $problems), 'examples');
});

test('remote API examples: the documentation pages are up to date', function (TestContext $t) {
	if(!is_dir(EXAMPLES_DIR)) $t->skip('no remoting_client/examples next to the tests');
	list($rc, $out) = $t->sh('php '.escapeshellarg(dirname(EXAMPLES_DIR).'/API-docs/build.php').' --check 2>&1');
	$t->assertEquals(0, $rc, trim($out));
});

test('remote API examples: the SOAP examples run', function (TestContext $t) {
	if(!is_dir(EXAMPLES_DIR)) $t->skip('no remoting_client/examples next to the tests');
	$t->assertEquals('', implode("\n", examples_run($t, 'soap')), 'failed examples');
	$t->assertNoDatalogErrors();
});

test('remote API examples: the JSON examples run', function (TestContext $t) {
	if(!is_dir(EXAMPLES_DIR)) $t->skip('no remoting_client/examples next to the tests');
	$t->assertEquals('', implode("\n", examples_run($t, 'json')), 'failed examples');
	$t->assertNoDatalogErrors();
});
