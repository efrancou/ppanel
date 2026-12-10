<?php
/* Hosting functions of the sites module, end to end: remote API / panel -> server.sh -> effect on the server */

// shortcut: Apache only (vhost path, configtest), add nginx when an nginx test image is used

/* PHP version of the system PHP, the default PHP-FPM of new websites */
function sites_php() {
	return PHP_MAJOR_VERSION.'.'.PHP_MINOR_VERSION;
}

/* GET of a website on this server, returns the body */
function sites_http(TestContext $t, $domain, $path = '/', $curl_args = '') {
	return $t->shOk('curl -s '.$curl_args.' -H '.escapeshellarg('Host: '.$domain).' '.escapeshellarg('http://127.0.0.1'.$path));
}

function sites_vhost_file($web) {
	return '/etc/apache2/sites-available/'.$web['domain'].'.vhost';
}

/* Writes a PHP script into the web folder that prints PHP version and process user, returns its URL path */
function sites_php_probe(TestContext $t, $web, $folder = 'web') {
	$file = $web['document_root'].'/'.$folder.'/probe.php';
	file_put_contents($file, "<?php echo 'probe:'.PHP_VERSION.':'.posix_getpwuid(posix_geteuid())['name'];\n");
	chown($file, $web['system_user']);
	chgrp($file, $web['system_group']);
	return '/probe.php';
}

function sites_assert_configtest(TestContext $t) {
	list($code, $out) = $t->sh('apache2ctl configtest');
	$t->assertTrue($code === 0 && strpos($out, 'Syntax OK') !== false, "apache2ctl configtest: $out");
}

/* Creates a website in the panel form, returns the web_domain record */
function sites_panel_create_website(TestContext $t, PanelClient $panel, $fields) {
	$domain = $t->uid('p').substr(bin2hex(random_bytes(2)), 0, 3).'.test';
	$r = $panel->submitForm('sites/web_vhost_domain_edit.php', 0, array_merge(array('domain' => $domain, 'php' => 'php-fpm'), $fields));
	$t->assertEquals(302, $r->status, 'website form saved: '.$r->formErrors().implode(' ', $r->phpErrors()));
	$web = $t->sqlRow("SELECT * FROM web_domain WHERE domain = ? AND type = 'vhost'", $domain);
	$t->assertTrue(is_array($web), 'website record of the panel form');
	return $web;
}

test('website created by the API: vhost, FPM pool, PHP runs as web user', function (TestContext $t) {
	$t->requireApache();
	$client = $t->createClient();
	$web = $t->createWebsite($client);
	$t->processDatalog();
	$web = $t->sqlRow('SELECT * FROM web_domain WHERE domain_id = ?', $web['domain_id']);

	$vhost = $t->shOk('cat '.escapeshellarg(sites_vhost_file($web)));
	$t->assertContains('ServerName '.$web['domain'], $vhost, 'vhost has the ServerName');
	$t->assertContains('DocumentRoot '.$web['document_root'].'/web', $vhost, 'vhost has the DocumentRoot');
	$t->shOk('test -L '.escapeshellarg('/etc/apache2/sites-enabled/100-'.$web['domain'].'.vhost'));
	$t->shOk('test -d '.escapeshellarg($web['document_root'].'/web'));
	$t->assertEquals($web['system_user'], $t->shOk('stat -c %U '.escapeshellarg($web['document_root'].'/web')), 'web folder owned by the web user');

	$pool = $t->shOk('cat /etc/php/'.sites_php().'/fpm/pool.d/web'.(int)$web['domain_id'].'.conf');
	$t->assertContains('user = '.$web['system_user'], $pool, 'FPM pool runs as the web user');

	$path = sites_php_probe($t, $web);
	$t->assertEquals('probe:'.$t->shOk('php-fpm'.sites_php().' -v | head -1 | cut -d" " -f2').':'.$web['system_user'], sites_http($t, $web['domain'], $path), 'PHP script output');
	sites_assert_configtest($t);
});

test('website update by the API is applied (PHP version, apache directive)', function (TestContext $t) {
	$t->requireApache();
	$client = $t->createClient();
	$web = $t->createWebsite($client);
	$t->processDatalog();
	$web = $t->sqlRow('SELECT * FROM web_domain WHERE domain_id = ?', $web['domain_id']);
	$path = sites_php_probe($t, $web);
	// another PHP version than the system PHP
	$other = sites_php() == '8.3' ? '8.2' : '8.3';
	$php_id = (int)$t->sqlValue('SELECT server_php_id FROM server_php WHERE name = ? AND server_id = ?', 'PHP '.$other, $web['server_id']);
	if(!$php_id) $t->skip("no PHP $other in server_php");

	$header = 'X-Ispc-Test-'.$t->uid();
	$t->api()->call('sites_web_domain_update', array('client_id' => $client['client_id'], 'primary_id' => $web['domain_id'],
		'params' => array('server_php_id' => $php_id, 'apache_directives' => 'Header set '.$header.' "yes"')));
	$t->processDatalog();

	$t->shOk("test -f /etc/php/$other/fpm/pool.d/web".(int)$web['domain_id'].'.conf');
	$t->shOk('test ! -e /etc/php/'.sites_php().'/fpm/pool.d/web'.(int)$web['domain_id'].'.conf');
	$t->assertContains("probe:$other.", sites_http($t, $web['domain'], $path), "PHP $other runs the script");
	$t->assertContains(strtolower($header).': yes', strtolower(sites_http($t, $web['domain'], '/', '-D - -o /dev/null')), 'header of the apache directive');
	sites_assert_configtest($t);
});

test('admin creates and changes a website in the panel', function (TestContext $t) {
	$t->requireApache();
	$client = $t->createClient();
	$panel = $t->panel();
	$web = sites_panel_create_website($t, $panel, array('client_group_id' => $client['sys_groupid']));
	$t->assertEquals($client['sys_groupid'], $web['sys_groupid'], 'website belongs to the client');
	$t->processDatalog();
	$web = $t->sqlRow('SELECT * FROM web_domain WHERE domain_id = ?', $web['domain_id']);
	$t->assertContains('probe:', sites_http($t, $web['domain'], sites_php_probe($t, $web)), 'PHP of the panel website');

	$header = 'X-Ispc-Panel-'.$t->uid();
	$r = $panel->submitForm('sites/web_vhost_domain_edit.php', $web['domain_id'], array('apache_directives' => 'Header set '.$header.' "yes"'), 'advanced');
	$t->assertEquals(302, $r->status, 'advanced tab saved: '.$r->formErrors());
	$t->processDatalog();
	$t->assertContains('Header set '.$header, $t->shOk('cat '.escapeshellarg(sites_vhost_file($web))), 'directive in the vhost');
	$t->assertContains(strtolower($header).': yes', strtolower(sites_http($t, $web['domain'], '/', '-D - -o /dev/null')), 'header is sent');
	sites_assert_configtest($t);
});

test('client creates and changes a website in the panel', function (TestContext $t) {
	$t->requireApache();
	$client = $t->createClient();
	$panel = $t->panel($client['username'], $client['password']);
	$web = sites_panel_create_website($t, $panel, array());
	$t->assertEquals($client['sys_groupid'], $web['sys_groupid'], 'website belongs to the client');
	$t->processDatalog();
	$web = $t->sqlRow('SELECT * FROM web_domain WHERE domain_id = ?', $web['domain_id']);
	$t->assertContains('probe:', sites_http($t, $web['domain'], sites_php_probe($t, $web)), 'PHP of the client website');

	// no PHP: .php files are neither run nor delivered as source (the vhost denies them)
	$r = $panel->submitForm('sites/web_vhost_domain_edit.php', $web['domain_id'], array('php' => 'no'));
	$t->assertEquals(302, $r->status, 'website form saved: '.$r->formErrors());
	$t->processDatalog();
	$t->assertEquals('no', $t->sqlValue('SELECT php FROM web_domain WHERE domain_id = ?', $web['domain_id']), 'php setting saved');
	$t->assertContains('403 ', sites_http($t, $web['domain'], '/probe.php', '-i'), 'PHP file is denied');
	sites_assert_configtest($t);
});

test('vhost subdomain of a website is served from its folder', function (TestContext $t) {
	$t->requireApache();
	$client = $t->createClient();
	$web = $t->createWebsite($client);
	$t->processDatalog();
	$web = $t->sqlRow('SELECT * FROM web_domain WHERE domain_id = ?', $web['domain_id']);

	$sub = 'sub.'.$web['domain'];
	$params = array('server_id' => $web['server_id'], 'ip_address' => '*', 'domain' => $sub, 'type' => 'vhostsubdomain',
		'parent_domain_id' => $web['domain_id'], 'web_folder' => 'sub', 'vhost_type' => 'name', 'hd_quota' => -1, 'traffic_quota' => -1,
		'cgi' => 'n', 'ssi' => 'n', 'suexec' => 'y', 'errordocs' => 1, 'subdomain' => 'none', 'php' => 'php-fpm', 'redirect_type' => '',
		'redirect_path' => '', 'ssl' => 'n', 'ssl_letsencrypt' => 'n', 'stats_type' => '', 'allow_override' => 'All', 'apache_directives' => '',
		'php_open_basedir' => '', 'pm' => 'ondemand', 'pm_max_requests' => 0, 'pm_process_idle_timeout' => 10, 'custom_php_ini' => '',
		'backup_interval' => 'none', 'backup_copies' => 1, 'active' => 'y', 'traffic_quota_lock' => 'n', 'http_port' => '80', 'https_port' => '443',
		'server_php_id' => 0, 'document_root' => '', 'system_user' => '', 'system_group' => '', 'log_retention' => 10);
	$t->api()->call('sites_web_vhost_subdomain_add', array('client_id' => $client['client_id'], 'params' => $params));
	$t->processDatalog();

	$subweb = $t->sqlRow("SELECT * FROM web_domain WHERE domain = ? AND type = 'vhostsubdomain'", $sub);
	$t->assertEquals($web['system_user'], $subweb['system_user'], 'subdomain runs as the user of the website');
	$t->assertContains('DocumentRoot '.$web['document_root'].'/sub', $t->shOk('cat '.escapeshellarg('/etc/apache2/sites-available/'.$sub.'.vhost')), 'vhost of the subdomain');
	$path = sites_php_probe($t, $web, 'sub');
	$t->assertContains(':'.$web['system_user'], sites_http($t, $sub, $path), 'PHP of the subdomain');
	sites_assert_configtest($t);
});

test('alias domain of a website is served by the website', function (TestContext $t) {
	$t->requireApache();
	$client = $t->createClient();
	$web = $t->createWebsite($client);
	$t->processDatalog();
	$web = $t->sqlRow('SELECT * FROM web_domain WHERE domain_id = ?', $web['domain_id']);
	$path = sites_php_probe($t, $web);

	$alias = $t->uid('a').'.test';
	$t->api()->call('sites_web_aliasdomain_add', array('client_id' => $client['client_id'], 'params' => array(
		'server_id' => $web['server_id'], 'domain' => $alias, 'type' => 'alias', 'parent_domain_id' => $web['domain_id'],
		'subdomain' => 'www', 'redirect_type' => '', 'redirect_path' => '', 'active' => 'y')));
	$t->processDatalog();

	$t->assertContains($alias, $t->shOk('grep ServerAlias '.escapeshellarg(sites_vhost_file($web))), 'ServerAlias in the vhost');
	$t->assertContains(':'.$web['system_user'], sites_http($t, $alias, $path), 'alias domain serves the website');
	$t->assertContains(':'.$web['system_user'], sites_http($t, 'www.'.$alias, $path), 'www of the alias domain');
	sites_assert_configtest($t);
});

test('FTP user can log in and upload into the website', function (TestContext $t) {
	$client = $t->createClient();
	$web = $t->createWebsite($client);
	$t->processDatalog();
	$web = $t->sqlRow('SELECT * FROM web_domain WHERE domain_id = ?', $web['domain_id']);

	$user = $t->uid('ftp');
	$password = 'Ftp-'.bin2hex(random_bytes(6));
	$t->api()->call('sites_ftp_user_add', array('client_id' => $client['client_id'], 'params' => array(
		'server_id' => $web['server_id'], 'parent_domain_id' => $web['domain_id'], 'username' => $user, 'password' => $password,
		'quota_size' => -1, 'active' => 'y', 'uid' => $web['system_user'], 'gid' => $web['system_group'], 'dir' => $web['document_root'],
		'quota_files' => -1, 'ul_ratio' => -1, 'dl_ratio' => -1, 'ul_bandwidth' => -1, 'dl_bandwidth' => -1)));
	$t->processDatalog();

	// pure-ftpd reads its users from ftp_user of dbispconfig
	$row = $t->sqlRow('SELECT active, dir, uid FROM ftp_user WHERE username = ?', $user);
	$t->assertEquals(array('active' => 'y', 'dir' => $web['document_root'], 'uid' => $web['system_user']), $row, 'ftp_user record');

	$auth = escapeshellarg($user.':'.$password);
	$t->assertContains('web', $t->shOk("curl -s --user $auth ftp://127.0.0.1/"), 'FTP listing of the website');
	$t->shOk("printf ftp-upload | curl -s --user $auth -T - ftp://127.0.0.1/web/ftp.txt");
	$file = $web['document_root'].'/web/ftp.txt';
	$t->assertEquals('ftp-upload', file_get_contents($file), 'uploaded file');
	$t->assertEquals($web['system_user'], $t->shOk('stat -c %U '.escapeshellarg($file)), 'uploaded file owned by the web user');
	list($code) = $t->sh('curl -s --user '.escapeshellarg($user.':wrong').' ftp://127.0.0.1/');
	$t->assertTrue($code !== 0, 'login with a wrong password fails');
});

test('shell user is created as Linux user with its password', function (TestContext $t) {
	$client = $t->createClient(array('limit_shell_user' => 5));
	$web = $t->createWebsite($client);
	$t->processDatalog();
	$web = $t->sqlRow('SELECT * FROM web_domain WHERE domain_id = ?', $web['domain_id']);

	$user = $t->uid('ssh');
	$password = 'Ssh-'.bin2hex(random_bytes(6));
	$t->api()->call('sites_shell_user_add', array('client_id' => $client['client_id'], 'params' => array(
		'server_id' => $web['server_id'], 'parent_domain_id' => $web['domain_id'], 'username' => $user, 'password' => $password,
		'quota_size' => -1, 'active' => 'y', 'puser' => $web['system_user'], 'pgroup' => $web['system_group'], 'shell' => '/bin/bash',
		'dir' => $web['document_root'], 'chroot' => 'no')));
	$t->processDatalog();

	$passwd = explode(':', $t->shOk('getent passwd '.escapeshellarg($user)));
	$t->assertEquals($t->shOk('id -u '.escapeshellarg($web['system_user'])), $passwd[2], 'shell user has the uid of the web user');
	$t->assertEquals($web['document_root'].'/home/'.$user, $passwd[5], 'home directory');
	$t->assertEquals('/bin/bash', $passwd[6], 'login shell');
	$t->shOk('test -d '.escapeshellarg($passwd[5]));
	$hash = explode(':', $t->shOk('getent shadow '.escapeshellarg($user)))[1];
	$t->assertEquals($hash, crypt($password, $hash), 'password in /etc/shadow');
});

test('cron job is written to /etc/cron.d', function (TestContext $t) {
	$client = $t->createClient(array('limit_cron' => -1));
	$web = $t->createWebsite($client);
	$t->processDatalog();
	$web = $t->sqlRow('SELECT * FROM web_domain WHERE domain_id = ?', $web['domain_id']);

	$url = 'http://'.$web['domain'].'/cron-'.$t->uid().'.php';
	$t->api()->call('sites_cron_add', array('client_id' => $client['client_id'], 'params' => array(
		'server_id' => $web['server_id'], 'parent_domain_id' => $web['domain_id'], 'type' => 'url', 'command' => $url,
		'run_min' => '17', 'run_hour' => '3', 'run_mday' => '*', 'run_month' => '*', 'run_wday' => '*', 'log' => 'n', 'active' => 'y')));
	$t->processDatalog();

	$cron = $t->shOk('cat '.escapeshellarg('/etc/cron.d/ispc_'.$web['system_user']));
	$t->assertTrue((bool)preg_match('/^17\s+3\s+\*\s+\*\s+\*\s+'.preg_quote($web['system_user'], '/').'\s+.*'.preg_quote($url, '/').'/m', $cron), "cron line for the URL:\n$cron");
});

test('database user can log in to MariaDB and sees its database', function (TestContext $t) {
	$client = $t->createClient();
	$web = $t->createWebsite($client);
	$name = $t->uid('db');
	$password = 'Db-'.bin2hex(random_bytes(6));
	$db_user_id = $t->api()->call('sites_database_user_add', array('client_id' => $client['client_id'], 'params' => array(
		'server_id' => $web['server_id'], 'database_user' => $name, 'database_password' => $password)));
	$t->api()->call('sites_database_add', array('client_id' => $client['client_id'], 'params' => array(
		'server_id' => $web['server_id'], 'type' => 'mysql', 'parent_domain_id' => $web['domain_id'], 'database_name' => $name,
		'database_user_id' => $db_user_id, 'database_ro_user_id' => 0, 'database_charset' => 'utf8', 'database_quota' => -1,
		'remote_access' => 'n', 'remote_ips' => '', 'backup_interval' => 'none', 'backup_copies' => 1, 'active' => 'y')));
	$t->processDatalog();

	$mysql = 'mysql -N -h localhost -u '.escapeshellarg($name).' -p'.escapeshellarg($password);
	$t->assertContains($name, $t->shOk("$mysql -e 'SHOW DATABASES'"), 'database user sees its database');
	$t->shOk("$mysql ".escapeshellarg($name)." -e 'CREATE TABLE t (id INT); INSERT INTO t VALUES (42)'");
	$t->assertEquals('42', $t->shOk("$mysql ".escapeshellarg($name)." -e 'SELECT id FROM t'"), 'database user can write its database');
	list($code) = $t->sh('mysql -h localhost -u '.escapeshellarg($name).' -pwrong -e "SELECT 1"');
	$t->assertTrue($code !== 0, 'login with a wrong password fails');
});

test('website delete removes vhost, FPM pool and web user', function (TestContext $t) {
	$t->requireApache();
	$client = $t->createClient();
	$web = $t->createWebsite($client);
	$t->processDatalog();
	$web = $t->sqlRow('SELECT * FROM web_domain WHERE domain_id = ?', $web['domain_id']);
	$t->shOk('test -f '.escapeshellarg(sites_vhost_file($web)));
	$t->shOk('id '.escapeshellarg($web['system_user']));

	$t->api()->call('sites_web_domain_delete', array('primary_id' => $web['domain_id']));
	$t->processDatalog();

	$t->shOk('test ! -e '.escapeshellarg(sites_vhost_file($web)).' && test ! -e '.escapeshellarg('/etc/apache2/sites-enabled/100-'.$web['domain'].'.vhost'));
	$t->shOk('test ! -e /etc/php/'.sites_php().'/fpm/pool.d/web'.(int)$web['domain_id'].'.conf');
	list($code) = $t->sh('id '.escapeshellarg($web['system_user']));
	$t->assertTrue($code !== 0, 'web user is removed');
	$t->shOk('test ! -e '.escapeshellarg($web['document_root']));
	sites_assert_configtest($t);
});
