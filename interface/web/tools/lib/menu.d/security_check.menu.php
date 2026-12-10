<?php

// Menu

if($app->auth->is_admin()) {

	$items = array();

	$items[] = array( 'title'  => 'Security check',
		'target'  => 'content',
		'link' => 'tools/security_check.php',
		'html_id' => 'security_check');

	$module['nav'][] = array( 'title' => 'Security',
		'open'  => 1,
		'items' => $items);

	unset($items);
}

?>
