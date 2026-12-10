<?php
require_once '../../lib/config.inc.php';
require_once '../../lib/app.inc.php';

/******************************************
* Begin Form configuration
******************************************/

$list_def_file = "list/mail_relay_recipient.list.php";

/******************************************
* End Form configuration
******************************************/

//* Check permissions for module
$app->auth->check_module_permissions('mail');

//* Only administrators allowed
if(! $app->auth->is_admin()) { die( $app->lng("non_admin_error") ); }

$app->uses('listform_actions');
// $app->listform_actions->SQLExtWhere = "access = 'OK'";

$app->listform_actions->onLoad();


?>
