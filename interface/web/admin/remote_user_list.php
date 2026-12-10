<?php

require_once '../../lib/config.inc.php';
require_once '../../lib/app.inc.php';

// Path to the list definition file
$list_def_file = 'list/remote_user.list.php';

// Check the module permissions
if(!stristr($_SESSION['s']['user']['modules'], 'admin')) {
	header('Location: ../index.php');
	die();
}

if(!$app->auth->is_admin()) die('Allowed for administrators only.');

// Loading the class
$app->uses('listform_actions');

// Optional limit
// $app->listform_actions->SQLExtWhere = 'type = 'alias'';

class list_action extends listform_actions {

	//* Notice when the remote API is switched off in security_settings.ini
	public function onShowEnd() {
		global $app;

		$security_config = $app->getconf->get_security_config('permissions');
		$app->tpl->setVar('remote_api_disabled', ($security_config['remote_api_allowed'] ?? '') != 'yes' ? 1 : 0);
		parent::onShowEnd();
	}

}

// Start the form rendering and action ahndling
$list = new list_action;
$list->onLoad();

?>
