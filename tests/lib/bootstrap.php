<?php
/*
 * Test framework for ISPConfig 3: plain PHP, no dependencies. The tests run as root on a disposable
 * ISPConfig test server (see tests/README.md), they create and delete clients, websites and other records.
 *
 * A test file registers its tests with test(), each test gets a TestContext:
 *
 *   test('a client can create a website', function (TestContext $t) {
 *       $client = $t->createClient();
 *       ...
 *       $t->assertTrue($ok, 'website created');
 *   });
 */

require_once __DIR__.'/panel.php';
require_once __DIR__.'/remote_api.php';

class TestFailure extends Exception {
}

class TestSkipped extends Exception {
}

/* The registered tests: array of array(file, name, callable) */
$GLOBALS['ispc_tests'] = array();

function test($name, $fn) {
	$GLOBALS['ispc_tests'][] = array($GLOBALS['ispc_current_file'], $name, $fn);
}

/* Settings from the environment, defaults for the Docker test system of tests/docker */
function test_config($key) {
	static $defaults = array(
		'ISPC_URL' => 'https://localhost:8080',
		'ISPC_ADMIN_USER' => 'admin',
		'ISPC_ADMIN_PASSWORD' => 'ispc3admin',
		'ISPC_DIR' => '/usr/local/ispconfig',
	);
	$value = getenv($key);
	return ($value === false || $value === '') ? $defaults[$key] : $value;
}

/* True when the server runs Apache (the Apache plugin is enabled) */
function test_apache() {
	return is_link(test_config('ISPC_DIR').'/server/plugins-enabled/apache2_plugin.inc.php');
}

/* $conf of the server part (database credentials, server_id), read once: the file defines constants */
function server_conf() {
	static $cache = null;
	if($cache === null) {
		// config.inc.php unsets $conf, which would detach a static variable
		require test_config('ISPC_DIR').'/server/lib/config.inc.php';
		$cache = $conf;
	}
	return $cache;
}

class TestContext {
	public $name;
	private $cleanups = array();
	private $uid;
	private $fixture_no = 0; // numbers the clients and websites of a test, so their names never collide
	private $api;
	private $db;
	private $datalog_start;

	public function __construct($name) {
		$this->name = $name;
		$this->uid = substr(bin2hex(random_bytes(4)), 0, 6);
		$this->datalog_start = (int)$this->sqlValue('SELECT IFNULL(MAX(datalog_id), 0) FROM sys_datalog');
	}

	/* A short unique string for names of this test run, e.g. "t3f9a1c" */
	public function uid($prefix = 't') {
		return $prefix.$this->uid;
	}

	/* Registers a function that runs after the test, also when it fails (last registered runs first) */
	public function cleanup($fn) {
		array_unshift($this->cleanups, $fn);
	}

	public function runCleanups() {
		$errors = array();
		// a cleanup may register further cleanups (e.g. the first api() call), they run next
		while($this->cleanups) {
			$fn = array_shift($this->cleanups);
			try {
				$fn();
			} catch(Throwable $e) {
				$errors[] = $e->getMessage();
			}
		}
		if($this->api) $this->api->logout();
		return $errors;
	}

	// ---- assertions -------------------------------------------------------------------------

	public function fail($message) {
		throw new TestFailure($message);
	}

	public function skip($message) {
		throw new TestSkipped($message);
	}

	public function requireApache() {
		if(!test_apache()) $this->skip('the web server is not Apache');
	}

	public function assertTrue($value, $message) {
		if($value !== true) $this->fail($message.' (got '.var_export($value, true).')');
	}

	public function assertFalse($value, $message) {
		if($value !== false) $this->fail($message.' (got '.var_export($value, true).')');
	}

	public function assertEquals($expected, $actual, $message) {
		if($expected != $actual) $this->fail($message.' (expected '.var_export($expected, true).', got '.var_export($actual, true).')');
	}

	public function assertContains($needle, $haystack, $message) {
		if(strpos((string)$haystack, $needle) === false) $this->fail($message.' ("'.$needle.'" not found)');
	}

	public function assertNotContains($needle, $haystack, $message) {
		if(strpos((string)$haystack, $needle) !== false) $this->fail($message.' ("'.$needle.'" found)');
	}

	// ---- shell and files on the test server ---------------------------------------------------

	/* Runs a shell command, returns array(exit code, output incl. stderr) */
	public function sh($cmd) {
		exec($cmd.' 2>&1', $out, $code);
		// the command may have changed files and symlinks, is_file() and friends must not answer from the caches
		clearstatcache(true);
		return array($code, implode("\n", $out));
	}

	/* Runs a shell command that must succeed, returns its output */
	public function shOk($cmd) {
		list($code, $out) = $this->sh($cmd);
		if($code !== 0) $this->fail("command failed ($code): $cmd\n$out");
		return $out;
	}

	// ---- the ISPConfig database (dbispconfig of this server) ----------------------------------

	public function db() {
		if(!$this->db) {
			$conf = server_conf();
			mysqli_report(MYSQLI_REPORT_OFF);
			$this->db = new mysqli($conf['db_host'], $conf['db_user'], $conf['db_password'], $conf['db_database'], (int)$conf['db_port']);
			if($this->db->connect_errno) throw new Exception('database connection failed: '.$this->db->connect_error);
			$this->db->set_charset('utf8mb4');
		}
		return $this->db;
	}

	/* Query with ? placeholders (values are escaped and quoted), returns all rows */
	public function sql($query) {
		$args = array_slice(func_get_args(), 1);
		$db = $this->db();
		$query = preg_replace_callback('/\?/', function () use (&$args, $db) {
			$v = array_shift($args);
			return $v === null ? 'NULL' : "'".$db->real_escape_string((string)$v)."'";
		}, $query);
		$result = $db->query($query);
		// an update restarts the database server: connect again once
		if($result === false && in_array($db->errno, array(2006, 2013))) {
			$this->db = null;
			$db = $this->db();
			$result = $db->query($query);
		}
		if($result === false) throw new Exception('SQL error: '.$db->error.' in: '.$query);
		return $result === true ? array() : $result->fetch_all(MYSQLI_ASSOC);
	}

	public function sqlRow($query) {
		$rows = call_user_func_array(array($this, 'sql'), func_get_args());
		return $rows ? $rows[0] : null;
	}

	public function sqlValue($query) {
		$row = call_user_func_array(array($this, 'sqlRow'), func_get_args());
		return $row ? reset($row) : null;
	}

	// ---- server side processing ---------------------------------------------------------------

	/* Runs server.sh until the datalog of this server is processed, fails on datalog errors of this test */
	public function processDatalog($timeout = 180) {
		$server_id = (int)$this->sqlValue('SELECT server_id FROM server ORDER BY server_id LIMIT 1');
		$end = time() + $timeout;
		do {
			list(, $out) = $this->sh(test_config('ISPC_DIR').'/server/server.sh');
			// a fatal error stops server.sh at the same entry on every run
			if(preg_match('/PHP Fatal error:.*/', $out, $m)) $this->fail('server.sh: '.$m[0]);
			$done = (int)$this->sqlValue('SELECT updated FROM server WHERE server_id = ?', $server_id);
			$last = (int)$this->sqlValue('SELECT IFNULL(MAX(datalog_id), 0) FROM sys_datalog WHERE server_id IN (0, ?)', $server_id);
			if($done >= $last) {
				// server.sh changed files and symlinks, is_file() and friends must not answer from the caches
				clearstatcache(true);
				$this->assertNoDatalogErrors();
				$this->ensurePanelAnswers();
				return;
			}
			// another server.sh run (cron) holds the lock
			sleep(2);
		} while(time() < $end);
		$this->fail("datalog not processed within {$timeout}s (updated $done, newest $last)");
	}

	/* The web server can hang or die in the graceful reload that server.sh triggers (rare, seen with Apache):
	   restart it when the panel does not answer, so the following tests do not fail or wait for timeouts */
	private function ensurePanelAnswers() {
		$answers = function ($seconds) {
			$ch = curl_init(test_config('ISPC_URL').'/login/');
			curl_setopt_array($ch, array(CURLOPT_RETURNTRANSFER => true, CURLOPT_SSL_VERIFYPEER => false, CURLOPT_SSL_VERIFYHOST => 0, CURLOPT_TIMEOUT => $seconds));
			curl_exec($ch);
			$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
			curl_close($ch);
			return $code > 0;
		};
		// a reload may still be running, give it a moment
		for($i = 0; $i < 3; $i++) {
			if($answers(5)) return;
			sleep(2);
		}
		list($code) = $this->sh('systemctl cat apache2');
		$service = $code == 0 ? 'apache2' : 'nginx';
		fwrite(STDERR, "note: the panel did not answer after server.sh, restarting $service\n");
		$this->sh('systemctl restart '.$service);
		for($i = 0; $i < 10; $i++) {
			if($answers(5)) return;
			sleep(2);
		}
		$this->fail("the panel does not answer after a restart of $service");
	}

	public function assertNoDatalogErrors() {
		$rows = $this->sql("SELECT datalog_id, dbtable, dbidx, error FROM sys_datalog WHERE datalog_id > ? AND status = 'error'", $this->datalog_start);
		if($rows) $this->fail('datalog errors: '.json_encode($rows));
	}

	/* Sets keys of the server settings of this server (array(section => array(key => value))), the old settings are restored afterwards */
	public function serverConfig($values) {
		$server_id = (int)$this->sqlValue('SELECT server_id FROM server ORDER BY server_id LIMIT 1');
		$old = $this->sqlValue('SELECT config FROM server WHERE server_id = ?', $server_id);
		$this->cleanup(function () use ($server_id, $old) {
			$this->sql('UPDATE server SET config = ? WHERE server_id = ?', $old, $server_id);
		});
		$config = $old;
		foreach($values as $section => $keys) {
			foreach($keys as $key => $value) {
				// the lines of the section up to the key; values may contain [placeholders]
				$pattern = '/(^\['.preg_quote($section, '/').'\]\n(?:(?!\[).*\n)*?)'.preg_quote($key, '/').'=.*$/m';
				if(preg_match($pattern, $config)) $config = preg_replace($pattern, '${1}'.$key.'='.$value, $config);
				else $config = str_replace('['.$section."]\n", '['.$section."]\n".$key.'='.$value."\n", $config);
			}
		}
		$this->sql('UPDATE server SET config = ? WHERE server_id = ?', $config, $server_id);
	}

	// ---- panel and remote API clients ---------------------------------------------------------

	/* A panel session; without arguments logged in as admin */
	public function panel($username = null, $password = null) {
		$panel = new PanelClient(test_config('ISPC_URL'));
		if($username === null) {
			$username = test_config('ISPC_ADMIN_USER');
			$password = test_config('ISPC_ADMIN_PASSWORD');
		}
		$panel->login($username, $password);
		return $panel;
	}

	/* A temporary remote user with all functions, deleted after the test. Returns array(username, password) */
	public function remoteUser() {
		$user = $this->uid('api').bin2hex(random_bytes(2));
		$password = 'Api-'.bin2hex(random_bytes(8));
		$functions = array();
		foreach(glob(test_config('ISPC_DIR').'/interface/web/*/lib/remote.conf.php') as $file) {
			$function_list = array();
			include $file;
			$functions = array_merge($functions, array_keys($function_list));
		}
		$hash = crypt($password, '$6$rounds=5000$'.bin2hex(random_bytes(8)).'$');
		$this->sql("INSERT INTO remote_user (sys_userid, sys_groupid, sys_perm_user, sys_perm_group, remote_username, remote_password, remote_access, remote_ips, remote_functions)
			VALUES (1, 1, 'riud', 'riud', ?, ?, 'y', '', ?)", $user, $hash, implode(';', $functions));
		$this->cleanup(function () use ($user) {
			$this->sql('DELETE FROM remote_user WHERE remote_username = ?', $user);
		});
		return array($user, $password);
	}

	/* A remote API session of a temporary remote user with all functions */
	public function api() {
		if(!$this->api) {
			list($user, $password) = $this->remoteUser();
			$this->api = new RemoteApiClient(test_config('ISPC_URL').'/remote/json.php');
			$this->api->login($user, $password);
		}
		return $this->api;
	}

	// ---- fixtures -----------------------------------------------------------------------------

	/* Creates a client through the remote API, deleted after the test. Returns the client record incl. the password */
	public function createClient($params = array(), $reseller_id = 0) {
		$username = $this->uid('c').'n'.(++$this->fixture_no);
		$password = 'Client-'.bin2hex(random_bytes(6));
		$server_id = (int)$this->sqlValue('SELECT server_id FROM server ORDER BY server_id LIMIT 1');
		$params = array_merge(array(
			'company_name' => 'Test', 'contact_name' => 'Test '.$username, 'email' => $username.'@example.com',
			'username' => $username, 'password' => $password, 'language' => 'en', 'usertheme' => 'default',
			'country' => 'DE', 'customer_no' => '', 'vat_id' => '', 'street' => '', 'zip' => '', 'city' => '', 'state' => '',
			'telephone' => '', 'mobile' => '', 'fax' => '', 'internet' => '', 'icq' => '', 'notes' => '',
			'default_mailserver' => $server_id, 'default_webserver' => $server_id, 'default_dnsserver' => $server_id, 'default_dbserver' => $server_id,
			'mail_servers' => (string)$server_id, 'web_servers' => (string)$server_id, 'dns_servers' => (string)$server_id, 'db_servers' => (string)$server_id,
			'web_php_options' => 'no,php-fpm', 'ssh_chroot' => 'no,jailkit', 'limit_web_domain' => -1, 'limit_web_quota' => -1,
			'limit_web_subdomain' => -1, 'limit_web_aliasdomain' => -1, 'limit_ftp_user' => -1, 'limit_shell_user' => 0,
			'limit_maildomain' => -1, 'limit_mailbox' => -1, 'limit_mailalias' => -1, 'limit_mailforward' => -1,
			'limit_mailquota' => -1, 'limit_database' => -1, 'limit_database_quota' => -1, 'limit_cron' => 0,
			'limit_cron_type' => 'url', 'limit_cron_frequency' => 5, 'limit_traffic_quota' => -1,
			'limit_dns_zone' => -1, 'limit_dns_record' => -1, 'limit_client' => 0, 'parent_client_id' => 0,
			'template_master' => 0, 'template_additional' => '', 'created_at' => 0,
		), $params);
		$client_id = (int)$this->api()->call('client_add', array('reseller_id' => $reseller_id, 'params' => $params));
		// runs after the delete below: server.sh removes the client's websites, mailboxes etc. on the server
		$this->cleanup(function () {
			$this->processDatalog();
		});
		$this->cleanup(function () use ($client_id) {
			$this->api()->call('client_delete_everything', array('client_id' => $client_id));
		});
		$client = $this->sqlRow('SELECT * FROM client WHERE client_id = ?', $client_id);
		$client['password'] = $params['password'];
		$client['sys_groupid'] = (int)$this->sqlValue('SELECT groupid FROM sys_group WHERE client_id = ?', $client_id);
		return $client;
	}

	/* Creates a website (PHP-FPM) of a client through the remote API. Returns the web_domain record */
	public function createWebsite($client, $params = array()) {
		$server_id = (int)$client['default_webserver'];
		$params = array_merge(array(
			'server_id' => $server_id, 'ip_address' => '*', 'domain' => $this->uid('w').'n'.(++$this->fixture_no).'.test',
			'type' => 'vhost', 'parent_domain_id' => 0, 'vhost_type' => 'name', 'hd_quota' => -1, 'traffic_quota' => -1,
			'cgi' => 'n', 'ssi' => 'n', 'suexec' => 'y', 'errordocs' => 1, 'is_subdomainwww' => 1, 'subdomain' => 'www',
			'php' => 'php-fpm', 'redirect_type' => '', 'redirect_path' => '', 'ssl' => 'n', 'ssl_letsencrypt' => 'n',
			'stats_type' => '', 'allow_override' => 'All', 'apache_directives' => '', 'php_open_basedir' => '', 'pm' => 'ondemand',
			'pm_max_requests' => 0, 'pm_process_idle_timeout' => 10, 'custom_php_ini' => '', 'backup_interval' => 'none',
			'backup_copies' => 1, 'active' => 'y', 'traffic_quota_lock' => 'n', 'http_port' => '80', 'https_port' => '443',
			'server_php_id' => 0, 'document_root' => '', 'system_user' => '', 'system_group' => '', 'log_retention' => 10,
			'pm_max_children' => 10, 'pm_start_servers' => 2, 'pm_min_spare_servers' => 1, 'pm_max_spare_servers' => 5,
			'php_fpm_use_socket' => 'y',
		), $params);
		$id = (int)$this->api()->call('sites_web_domain_add', array('client_id' => $client['client_id'], 'params' => $params));
		return $this->sqlRow('SELECT * FROM web_domain WHERE domain_id = ?', $id);
	}
}
