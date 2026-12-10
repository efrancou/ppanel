<?php
/*
 * Builds the Markdown pages of the remote API documentation from the examples:
 * one page per function from the doc comment and the code of examples/<function>.php (SOAP)
 * and examples/json/<function>.php (JSON), and README.md with the list of all functions.
 *
 * php build.php          writes the pages
 * php build.php --check  only reports pages that are missing or not up to date (exit code 1)
 */

$doc_dir = __DIR__;
$example_dir = dirname(__DIR__) . '/examples';
$check = in_array('--check', $argv);

//* the modules of the overview, a function belongs to the first group with a matching prefix
$groups = array(
	'Login and session' => array('login', 'logout', 'get_function_list'),
	'Clients' => array('client_'),
	'Domains' => array('domains_'),
	'Websites' => array('sites_web_', 'sites_webdav_', 'quota_get_by_user', 'trafficquota_get_by_user', 'ftptrafficquota_data'),
	'FTP, shell and cron' => array('sites_ftp_', 'sites_shell_', 'sites_cron_'),
	'Databases' => array('sites_database', 'databasequota_'),
	'APS installer' => array('sites_aps_'),
	'Email' => array('mail_', 'mailquota_'),
	'DNS' => array('dns_'),
	'Server and system' => array('server_', 'system_', 'config_value_', 'sys_', 'monitor_', 'update_record_permissions'),
	'Virtual servers (OpenVZ)' => array('openvz_')
);

//* splits the doc comment of an example into its parts
function parse_doc($code, $file) {
	if(!preg_match('~^<\?php\s*/\*\*(.*?)\*/\s*~s', $code, $m)) return null;
	$lines = array();
	foreach(explode("\n", str_replace("\r", '', $m[1])) as $line) $lines[] = preg_replace('~^\s*\* ?~', '', $line);
	$doc = array('name' => '', 'description' => array(), 'parameters' => array(), 'returns' => array(), 'notes' => array());
	$section = 'name';
	foreach($lines as $line) {
		if($section == 'name') {
			if(trim($line) == '') continue;
			$doc['name'] = trim($line);
			$section = 'description';
		} elseif(preg_match('~^(Parameters|Returns|Notes):\s*(.*)$~', $line, $h)) {
			$section = strtolower($h[1]);
			if($h[2] != '') $doc[$section][] = $h[2];
		} else {
			$doc[$section][] = $line;
		}
	}
	foreach(array('description', 'returns', 'notes') as $key) $doc[$key] = trim(implode("\n", $doc[$key]));
	//* parameter lines start with "- name:", indented lines continue the previous one
	$params = array();
	foreach($doc['parameters'] as $line) {
		if(preg_match('~^- (\w+):\s*(.*)$~', $line, $p)) $params[] = array($p[1], $p[2]);
		elseif(trim($line) != '' && $params) $params[count($params) - 1][1] .= ' ' . trim($line);
	}
	$doc['parameters'] = $params;
	$doc['code'] = "<?php\n\n" . rtrim(substr($code, strlen($m[0]))) . "\n";
	if($doc['name'] . '.php' != basename($file)) return 'the first line of the doc comment is not the function name';
	return $doc;
}

function page($doc, $json_code) {
	$md = '# ' . $doc['name'] . "\n\n" . $doc['description'] . "\n\n## Parameters\n\n";
	foreach($doc['parameters'] as $p) $md .= '- `' . $p[0] . '`: ' . $p[1] . "\n";
	$md .= "\n## Returns\n\n" . ucfirst($doc['returns']) . "\n";
	if($doc['notes'] != '') $md .= "\n## Notes\n\n" . $doc['notes'] . "\n";
	$md .= "\n## SOAP example\n\n```php\n" . $doc['code'] . "```\n";
	$md .= "\n## JSON example\n\n```php\n" . rtrim(str_replace("\r", '', $json_code)) . "\n```\n";
	$md .= "\n[All functions](README.md)\n";
	return $md;
}

$pages = array();
$errors = array();
foreach(glob($example_dir . '/*.php') as $file) {
	$code = str_replace("\r", '', file_get_contents($file));
	$doc = parse_doc($code, $file);
	if($doc === null) continue; // config files and scripts without doc comment
	if(is_string($doc)) {
		$errors[] = basename($file) . ': ' . $doc;
		continue;
	}
	$json_file = $example_dir . '/json/' . basename($file);
	if(!is_file($json_file)) {
		$errors[] = basename($file) . ': no JSON example';
		continue;
	}
	$pages[$doc['name']] = array('md' => page($doc, file_get_contents($json_file)), 'description' => $doc['description']);
}
ksort($pages);

//* the overview: endpoints, the example files and the functions by module
$readme = file_get_contents($doc_dir . '/README.head.md');
$listed = array();
foreach($groups as $title => $prefixes) {
	$rows = '';
	foreach($pages as $name => $page) {
		if(isset($listed[$name])) continue;
		foreach($prefixes as $prefix) {
			if(strpos($name, $prefix) === 0) {
				$first = strtok($page['description'], "\n");
				$rows .= '- [' . $name . '](' . $name . '.md): ' . $first . "\n";
				$listed[$name] = true;
				break;
			}
		}
	}
	if($rows != '') $readme .= "\n## " . $title . "\n\n" . $rows;
}
foreach(array_diff_key($pages, $listed) as $name => $page) $errors[] = $name . ': no group in build.php';

$files = array('README.md' => $readme);
foreach($pages as $name => $page) $files[$name . '.md'] = $page['md'];

$changed = array();
foreach($files as $name => $content) {
	$path = $doc_dir . '/' . $name;
	if(!is_file($path) || str_replace("\r", '', file_get_contents($path)) !== $content) {
		$changed[] = $name;
		if(!$check) file_put_contents($path, $content);
	}
}
//* pages of functions that have no example any more
foreach(glob($doc_dir . '/*.md') as $path) {
	$name = basename($path);
	if($name == 'README.head.md' || isset($files[$name])) continue;
	$changed[] = $name . ' (removed)';
	if(!$check) unlink($path);
}

foreach($errors as $error) echo 'ERROR: ' . $error . "\n";
if($check) {
	foreach($changed as $name) echo 'not up to date: ' . $name . "\n";
	exit($errors || $changed ? 1 : 0);
}
echo count($pages) . ' pages, ' . count($changed) . " written or removed\n";
exit($errors ? 1 : 0);
