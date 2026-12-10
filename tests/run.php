<?php
/*
 * Runs the ISPConfig 3 tests. Only on a disposable test server, as root (see tests/README.md).
 *
 *   php run.php [--filter=<regex>] [--keep] [<test file or directory>...]
 *
 * Without paths the tests in tests/functional are run. --filter selects tests by "file: name",
 * --keep skips the cleanup of the records a test created (for debugging).
 * Exit code: 0 all passed, 1 a test failed, 2 usage error.
 */

require_once __DIR__.'/lib/bootstrap.php';

$filter = null;
$keep = false;
$paths = array();
foreach(array_slice($argv, 1) as $arg) {
	if(substr($arg, 0, 9) == '--filter=') {
		$filter = substr($arg, 9);
	} elseif($arg == '--keep') {
		$keep = true;
	} elseif(substr($arg, 0, 2) == '--') {
		fwrite(STDERR, "unknown option $arg\n");
		exit(2);
	} else {
		$paths[] = $arg;
	}
}
if(!$paths) $paths[] = __DIR__.'/functional';
if(function_exists('posix_geteuid') && posix_geteuid() !== 0) {
	fwrite(STDERR, "the tests have to run as root on the ISPConfig test server\n");
	exit(2);
}

$files = array();
foreach($paths as $path) {
	if(is_dir($path)) {
		$found = glob(rtrim($path, '/').'/*.test.php');
		sort($found);
		$files = array_merge($files, $found);
	} elseif(is_file($path)) {
		$files[] = $path;
	} else {
		fwrite(STDERR, "not found: $path\n");
		exit(2);
	}
}
foreach($files as $file) {
	$GLOBALS['ispc_current_file'] = basename($file);
	require $file;
}

$passed = $failed = $skipped = 0;
$start = microtime(true);
foreach($GLOBALS['ispc_tests'] as $entry) {
	list($file, $name, $fn) = $entry;
	$label = "$file: $name";
	if($filter !== null && !preg_match('/'.str_replace('/', '\/', $filter).'/i', $label)) continue;
	$t0 = microtime(true);
	$status = 'PASS';
	$detail = '';
	$t = null;
	try {
		$t = new TestContext($name);
		$fn($t);
		$passed++;
	} catch(TestSkipped $e) {
		$status = 'SKIP';
		$detail = $e->getMessage();
		$skipped++;
	} catch(Throwable $e) {
		$status = 'FAIL';
		$detail = ($e instanceof TestFailure ? '' : get_class($e).': ').$e->getMessage()
			.' at '.basename($e->getFile()).':'.$e->getLine();
		$failed++;
	}
	if($t && !$keep) {
		foreach($t->runCleanups() as $error) $detail .= "\n    cleanup: $error";
	}
	printf("%s %s (%.1fs)\n", $status, $label, microtime(true) - $t0);
	if($detail !== '') echo '    '.str_replace("\n", "\n    ", trim($detail))."\n";
}
printf("\n%d passed, %d failed, %d skipped in %.0fs\n", $passed, $failed, $skipped, microtime(true) - $start);
exit($failed ? 1 : 0);
