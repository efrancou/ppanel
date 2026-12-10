<?php

/*
Copyright (c) 2025, Till Brehm, ISPConfig UG
All rights reserved.

Redistribution and use in source and binary forms, with or without modification,
are permitted provided that the following conditions are met:

    * Redistributions of source code must retain the above copyright notice,
      this list of conditions and the following disclaimer.
    * Redistributions in binary form must reproduce the above copyright notice,
      this list of conditions and the following disclaimer in the documentation
      and/or other materials provided with the distribution.
    * Neither the name of ISPConfig nor the names of its contributors
      may be used to endorse or promote products derived from this software without
      specific prior written permission.

THIS SOFTWARE IS PROVIDED BY THE COPYRIGHT HOLDERS AND CONTRIBUTORS "AS IS" AND
ANY EXPRESS OR IMPLIED WARRANTIES, INCLUDING, BUT NOT LIMITED TO, THE IMPLIED
WARRANTIES OF MERCHANTABILITY AND FITNESS FOR A PARTICULAR PURPOSE ARE DISCLAIMED.
IN NO EVENT SHALL THE COPYRIGHT OWNER OR CONTRIBUTORS BE LIABLE FOR ANY DIRECT,
INDIRECT, INCIDENTAL, SPECIAL, EXEMPLARY, OR CONSEQUENTIAL DAMAGES (INCLUDING,
BUT NOT LIMITED TO, PROCUREMENT OF SUBSTITUTE GOODS OR SERVICES; LOSS OF USE,
DATA, OR PROFITS; OR BUSINESS INTERRUPTION) HOWEVER CAUSED AND ON ANY THEORY
OF LIABILITY, WHETHER IN CONTRACT, STRICT LIABILITY, OR TORT (INCLUDING
NEGLIGENCE OR OTHERWISE) ARISING IN ANY WAY OUT OF THE USE OF THIS SOFTWARE,
EVEN IF ADVISED OF THE POSSIBILITY OF SUCH DAMAGE.
*/

require_once '../../lib/config.inc.php';
require_once '../../lib/app.inc.php';

//* Check permissions for module
$app->auth->check_module_permissions('admin');

//* This is only allowed for administrators
if(!$app->auth->is_admin()) die('Allowed for administrators only.');

$app->uses('tpl,extension_installer');

$app->tpl->newTemplate('form.tpl.htm');
$app->tpl->setInclude('content_tpl', 'templates/extension_install_list.htm');

// get extensions from monitor_data table
$records = $app->extension_installer->getInstalledExtensions();
$records_out = [];
if(!empty($records)) {
    foreach($records as $record) {
        $record['active'] = $record['active'] == true ? 'Yes' : 'No';
        // resolve server name
        $record['server_name'] = $app->extension_installer->getServerName($record['server_id']);
        $records_out[] = $record;
    }
}
unset($records);

$app->tpl->setLoop('records', $app->functions->htmlentities($records_out));
$app->tpl->setVar('has_records', !empty($records_out));

//* load language file
$lng_file = 'lib/lang/'.$app->functions->check_language($_SESSION['s']['language']).'_extension_install_list.lng';
include $lng_file;
$app->tpl->setVar($wb);

// Check if there are any pending installs in sys_remoteaction
$pending_installs = $app->extension_installer->getPendingInstalls();

$app->tpl->setVar('has_pending_installs', !empty($pending_installs));

$csrf_token = $app->auth->csrf_token_get('extension_install_list');
$app->tpl->setVar('csrf_id', $csrf_token['csrf_id']);
$app->tpl->setVar('csrf_key', $csrf_token['csrf_key']);

$app->tpl_defaults();
$app->tpl->pparse();