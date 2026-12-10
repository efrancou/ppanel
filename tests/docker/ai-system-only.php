<?php
// Runs the ISPConfig autoinstaller (ispconfig-ai.tar.gz of https://get.ispconfig.org) unchanged
// up to the command that downloads and installs ISPConfig 3, and stops there. Result: the
// system exactly as the autoinstaller prepares it, without ISPConfig. Used for a slave server,
// which is then installed with install.php in expert mode.
// Usage: php ai-system-only.php <unpacked autoinstaller dir> <autoinstaller options...>
// Prints "AI-SYSTEM-ONLY: done" on success. Depends on internals of the autoinstaller
// (ISPConfig::init(), ISPConfigBaseOS::getOSVersion(), runPerfectSetup(), exec()).

if($argc < 2 || !is_file($argv[1].'/ispconfig.ai.php')) {
	fwrite(STDERR, "usage: php ai-system-only.php <autoinstaller dir> <options>\n");
	exit(2);
}
// the constants of ispconfig.ai.php
define('APP_DIR', realpath($argv[1]));
define('LIB_DIR', APP_DIR.'/lib');
define('LOG_DIR', '/root/ispconfig-install-log');
define('TMP_DIR', APP_DIR.'/var/tmp');
define('CACHE_DIR', APP_DIR.'/var/cache');
require_once LIB_DIR.'/class.ISPConfig.inc.php';

class AIStopAtISPConfig extends Exception {
}

// the options as the autoinstaller reads them (ISPConfig::init() parses $_SERVER['argv'])
$_SERVER['argv'] = array_merge(array('ispconfig.ai.php'), array_slice($argv, 2));
$_SERVER['argc'] = count($_SERVER['argv']);
$init = new ReflectionMethod('ISPConfig', 'init');
if(PHP_VERSION_ID < 80100) $init->setAccessible(true);
$init->invoke(null);
if(!empty($_GET['debug'])) ISPConfigLog::setLogPriority(ISPConfigLog::PRIO_DEBUG);

try {
	$os = ISPConfigBaseOS::getOSVersion();
	// the OS class that ISPConfigBaseOS::getOSInstance() would choose
	$class = 'ISPConfig'.ucfirst($os['ID']).str_replace('.', '', $os['VERSION']).'OS';
	if(!is_file(LIB_DIR.'/os/class.'.$class.'.inc.php')) $class = 'ISPConfig'.ucfirst($os['ID']).'OS';
	if(!class_exists($class)) throw new Exception('no OS class '.$class);
	// the same class; every command runs as before except the installation of ISPConfig 3
	eval('class AISystemOnlyOS extends '.$class.' {
		public function exec($cmd, $returncodes_ok = array(), $tries = 1, $retry_codes = null) {
			if(strpos($cmd, "ispconfig3_install") !== false) throw new AIStopAtISPConfig($cmd);
			return parent::exec($cmd, $returncodes_ok, $tries, $retry_codes);
		}
	}');
	ISPConfigLog::info('Starting perfect server setup for '.$os['NAME'].' (system only, without ISPConfig)', true);
	$installer = new AISystemOnlyOS();
	$installer->runPerfectSetup();
	ISPConfigLog::error('Exception occurred: the autoinstaller finished without reaching the ISPConfig installation', true);
	exit(1);
} catch(AIStopAtISPConfig $e) {
	// the generated answer file contains passwords and is not needed
	if(is_file('/tmp/ispconfig.autoinstall.ini')) unlink('/tmp/ispconfig.autoinstall.ini');
	ISPConfigLog::info('AI-SYSTEM-ONLY: done', true);
	exit(0);
} catch(Exception $e) {
	ISPConfigLog::error('Exception occurred: '.get_class($e).' -> '.$e->getMessage(), true);
	exit(1);
}
