<?php
/*
 * Settings forms: every value that ISPConfig itself writes into the server settings, the system settings and the
 * additional PHP versions passes the filters and validators of its form field (server.ini.master, the
 * distribution values the installer puts into it, system.ini.master, values of the ISPConfig autoinstaller).
 */

/* Source tree with install/: the repository of this test, else the copy of the Docker helper */
function settings_values_src() {
	foreach(array(dirname(__DIR__, 2), '/root/ispconfig3_src') as $dir) {
		if(is_file($dir.'/install/tpl/server.ini.master')) return $dir;
	}
	return null;
}

/* Same parser as ini_to_array() of the installer and ini_parser of the panel */
function settings_values_ini($file) {
	$config = array();
	$section = null;
	foreach(explode("\n", str_replace("\r\n", "\n", file_get_contents($file))) as $line) {
		$line = trim($line);
		if(preg_match('/^\[([\w\d_]+)\]$/', $line, $m)) $section = strtolower($m[1]);
		elseif($section !== null && preg_match('/^([\w\d_]+)=(.*)$/', $line, $m)) $config[$section][trim($m[1])] = trim($m[2]);
	}
	return $config;
}

function settings_values_dist_conf($file) {
	$conf = array();
	ob_start();
	include $file;
	ob_end_clean();
	return $conf;
}

/* array(form, tab, field, value, source) for every value ISPConfig writes */
function settings_values_entries(TestContext $t, $src) {
	$entries = array();
	foreach(array('server_config' => 'server.ini.master', 'system_config' => 'system.ini.master') as $form => $file) {
		foreach(settings_values_ini($src.'/install/tpl/'.$file) as $section => $values) {
			foreach($values as $key => $value) $entries[] = array($form, $section, $key, $value, $file);
		}
	}
	// distribution values: the $tpl_ini_array[..][..] = $conf[..][..] lines of installer_base::configure_ispconfig()
	preg_match_all('/^\s*\$tpl_ini_array\[\'(\w+)\'\]\[\'(\w+)\'\]\s*=\s*\$conf\[\'(\w+)\'\](?:\[\'(\w+)\'\])?;/m', file_get_contents($src.'/install/lib/installer_base.lib.php'), $mappings, PREG_SET_ORDER);
	$t->assertTrue(count($mappings) >= 20, 'distribution value lines found in installer_base.lib.php ('.count($mappings).')');
	$dist_files = glob($src.'/install/dist/conf/*.conf.php');
	$t->assertTrue(count($dist_files) >= 10, 'distribution files found');
	foreach($dist_files as $file) {
		$dist = settings_values_dist_conf($file);
		$source = 'dist/conf/'.basename($file);
		foreach($mappings as $m) {
			$value = (isset($m[4]) && $m[4] !== '') ? (isset($dist[$m[3]][$m[4]]) ? $dist[$m[3]][$m[4]] : null) : (isset($dist[$m[3]]) ? $dist[$m[3]] : null);
			if(is_scalar($value)) $entries[] = array('server_config', $m[1], $m[2], (string)$value, $source);
		}
		if(isset($dist['awstats']) && is_array($dist['awstats'])) {
			foreach($dist['awstats'] as $key => $value) $entries[] = array('server_config', 'web', 'awstats_'.$key, (string)$value, $source);
		}
	}
	// additional PHP versions as the autoinstaller creates them, empty where a field is optional
	$php = array(
		'php_name' => array('name' => array('PHP 8.3')),
		'php_fastcgi' => array('php_fastcgi_binary' => array('/usr/bin/php-cgi8.3', ''), 'php_fastcgi_ini_dir' => array('/etc/php/8.3/cgi', '')),
		'php_fpm' => array('php_fpm_init_script' => array('php8.3-fpm', 'php8.4-fpm', 'php-fpm', '/etc/init.d/php8.3-fpm', ''), 'php_fpm_ini_dir' => array('/etc/php/8.3/fpm', ''),
			'php_fpm_pool_dir' => array('/etc/php/8.3/fpm/pool.d', ''), 'php_fpm_socket_dir' => array('/run/php', '')),
		'php_cli' => array('php_cli_binary' => array('/usr/bin/php8.3'), 'php_jk_section' => array('php8_3')),
	);
	foreach($php as $tab => $fields) {
		foreach($fields as $key => $values) {
			foreach($values as $value) $entries[] = array('server_php', $tab, $key, $value, 'autoinstaller');
		}
	}
	return $entries;
}

/* Runs the filters and validators of the installed panel for each entry, returns array(number checked, refused lines) */
function settings_values_check(TestContext $t, array $entries) {
	$dir = sys_get_temp_dir().'/'.$t->uid('settings-values');
	mkdir($dir, 0700);
	$t->cleanup(function () use ($t, $dir) {
		$t->sh('rm -rf '.escapeshellarg($dir));
	});
	file_put_contents($dir.'/entries.json', json_encode($entries));
	file_put_contents($dir.'/check.php', '<?php
define("REMOTE_API_CALL", true);
chdir($argv[1]."/interface/web/remote");
require "../../lib/config.inc.php";
$conf["start_session"] = false;
require "../../lib/app.inc.php";
$app->uses("remoting_lib");
function form_def($name) {
	global $app, $conf;
	include "../admin/form/".$name.".tform.php";
	return $form;
}
$forms = array();
$checked = 0;
$refused = array();
foreach(json_decode(file_get_contents($argv[2]), true) as $e) {
	list($form, $tab, $key, $value, $source) = $e;
	if(!isset($forms[$form])) $forms[$form] = form_def($form);
	if(!isset($forms[$form]["tabs"][$tab]["fields"][$key])) continue;
	$field = $forms[$form]["tabs"][$tab]["fields"][$key];
	if(isset($field["filters"]) && is_array($field["filters"])) $value = $app->remoting_lib->filterField($key, $value, $field["filters"], "SAVE");
	// the uid mapping check compares with the stored setting and the mail users, not the value
	$validators = array_filter(isset($field["validators"]) && is_array($field["validators"]) ? $field["validators"] : array(), function ($v) {
		return !(isset($v["class"]) && $v["class"] == "validate_server_mail_config");
	});
	if(!$validators) continue;
	$app->remoting_lib->errorMessage = "";
	$app->remoting_lib->validateField($key, $value, $validators);
	$checked++;
	if($app->remoting_lib->errorMessage !== "") $refused[] = "$form $tab.$key = \"$value\" ($source): ".trim(strip_tags($app->remoting_lib->errorMessage));
}
file_put_contents($argv[3], json_encode(array($checked, array_values(array_unique($refused)))));
');
	$t->shOk('php '.escapeshellarg($dir.'/check.php').' '.escapeshellarg(test_config('ISPC_DIR')).' '.escapeshellarg($dir.'/entries.json').' '.escapeshellarg($dir.'/result.json'));
	$result = json_decode((string)@file_get_contents($dir.'/result.json'), true);
	$t->assertTrue(is_array($result), 'result of the check script');
	return $result;
}

test('settings forms accept every value ISPConfig writes', function (TestContext $t) {
	$src = settings_values_src();
	if($src === null) $t->skip('no source tree with install/ (repository or /root/ispconfig3_src)');
	list($checked, $refused) = settings_values_check($t, settings_values_entries($t, $src));
	if($refused) $t->fail(count($refused)." values refused by their settings field:\n".implode("\n", $refused));
	$t->assertTrue($checked >= 100, "values checked by a validator ($checked)");
});
