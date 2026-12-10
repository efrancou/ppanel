<?php
/*
Copyright (c) 2010 Till Brehm, projektfarm Gmbh and Oliver Vogel www.muv.com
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


/******************************************
* Begin Form configuration
******************************************/

$tform_def_file = "form/domain.tform.php";

/******************************************
* End Form configuration
******************************************/

require_once '../../lib/config.inc.php';
require_once '../../lib/app.inc.php';

//* Check permissions for module
$app->auth->check_module_permissions('client');

// Loading classes
$app->uses('tpl,tform,tform_actions');
$app->load('tform_actions');

//* load language file
$lng_file = 'lib/lang/'.$app->functions->check_language($_SESSION['s']['language']).'.lng';
include $lng_file;


class page_action extends tform_actions {

	function onShowNew() {
		global $app, $conf, $wb;

		// Only admins can add domains, so we don't need any check

		$app->tpl->setVar($wb);

		parent::onShowNew();
	}

	//* Stops with the message of the domain module when the user has reached the domain limit
	private function checkDomainLimit() {
		global $app;

		if($_SESSION["s"]["user"]["typ"] != 'admin' && $this->id == 0) {
			if(!$app->tform->checkClientLimit('limit_domainmodule')) {
				$app->uses('ini_parser,getconf');
				$settings = $app->getconf->get_global_config('domains');
				if ($settings['use_domain_module'] == 'y') {
					$app->error($settings['new_domain_html']);
				}
			}
		}
	}

	function onShowEnd() {
		global $app, $conf, $wb;

		$this->checkDomainLimit();

		if($_SESSION["s"]["user"]["typ"] == 'admin') {
			// Getting Clients of the user
			//$sql = "SELECT groupid, name FROM sys_group WHERE client_id > 0 ORDER BY name";
			$sql = "SELECT sys_group.groupid, sys_group.name, CONCAT(IF(client.company_name != '', CONCAT(client.company_name, ' :: '), ''), client.contact_name, ' (', client.username, IF(client.customer_no != '', CONCAT(', ', client.customer_no), ''), ')') as contactname FROM sys_group, client WHERE sys_group.client_id = client.client_id AND sys_group.client_id > 0 ORDER BY client.company_name, client.contact_name, sys_group.name";
			$clients = $app->db->queryAllRecords($sql);
			$clients = $app->functions->htmlentities($clients);
			$client_group_ids = array();
			if(is_array($clients)) {
				foreach($clients as $rec) $client_group_ids[] = $rec['groupid'];
			}
			$selected_client_group_id = $app->auth->get_selected_client_group_id($this->dataRecord, $client_group_ids, 'domain', 'domain_id', $this->id);
			$client_select = '';
			if($_SESSION["s"]["user"]["typ"] == 'admin') $client_select .= "<option value='0'></option>";
			if(is_array($clients)) {
				foreach( $clients as $client) {
					$selected = ($client["groupid"] == $selected_client_group_id)?'SELECTED':'';
					$client_select .= "<option value='$client[groupid]' $selected>$client[contactname]</option>\r\n";
				}
			}
			$app->tpl->setVar("client_group_id", $client_select);

		} else {
			// Get the limits of the client
			$client_group_id = $app->functions->intval($_SESSION["s"]["user"]["default_group"]);
			$client = $app->db->queryOneRecord("SELECT client.client_id, client.contact_name, CONCAT(IF(client.company_name != '', CONCAT(client.company_name, ' :: '), ''), client.contact_name, ' (', client.username, IF(client.customer_no != '', CONCAT(', ', client.customer_no), ''), ')') as contactname, sys_group.name FROM sys_group, client WHERE sys_group.client_id = client.client_id and sys_group.groupid = ?", $client_group_id);
			$client = $app->functions->htmlentities($client);

			// Fill the client select field
			$sql = "SELECT sys_group.groupid, sys_group.name, CONCAT(IF(client.company_name != '', CONCAT(client.company_name, ' :: '), ''), client.contact_name, ' (', client.username, IF(client.customer_no != '', CONCAT(', ', client.customer_no), ''), ')') as contactname FROM sys_group, client WHERE sys_group.client_id = client.client_id AND client.parent_client_id = ? ORDER BY client.company_name, client.contact_name, sys_group.name";
			//die($sql);
			$records = $app->db->queryAllRecords($sql, $client['client_id']);
			$records = $app->functions->htmlentities($records);
			$tmp = $app->db->queryOneRecord("SELECT groupid FROM sys_group WHERE client_id = ?", $client['client_id']);
			//* Groups that the select field offers: the reseller himself and his sub clients.
			$client_group_ids = array($tmp['groupid']);
			if(is_array($records)) {
				foreach($records as $rec) $client_group_ids[] = $rec['groupid'];
			}
			$selected_client_group_id = $app->auth->get_selected_client_group_id($this->dataRecord, $client_group_ids, 'domain', 'domain_id', $this->id);
			$selected = ($tmp['groupid'] == $selected_client_group_id)?'SELECTED':'';
			$client_select = '<option value="'.$tmp['groupid'].'" '.$selected.'>'.$client['contactname'].'</option>';
			if(is_array($records)) {
				foreach( $records as $rec) {
					$selected = ($rec["groupid"] == $selected_client_group_id)?'SELECTED':'';
					$client_select .= "<option value='$rec[groupid]' $selected>$rec[contactname]</option>\r\n";
				}
			}
			$app->tpl->setVar("client_group_id", $client_select);
		}

		if($this->id > 0) {
			//* we are editing a existing record
			$app->tpl->setVar("edit_disabled", 1);
		} else {
			$app->tpl->setVar("edit_disabled", 0);
		}

		$app->tpl->setVar($wb);

		$csrf_token = $app->auth->csrf_token_get('_domain_del');
		$app->tpl->setVar('_csrf_id', $csrf_token['csrf_id']);
		$app->tpl->setVar('_csrf_key', $csrf_token['csrf_key']);

		$global_config = $app->getconf->get_global_config();
		$app->tpl->setVar('show_delete_on_forms', $global_config['misc']['show_delete_on_forms']);

		parent::onShowEnd();
	}

	//* True when the name is equal to, below or above a domain, zone, website or mail domain of an owner outside the user's groups
	private function nameOfOtherOwner($name) {
		global $app;

		$name = strtolower($app->functions->idn_encode($name));
		$groups = array_map('intval', explode(',', $_SESSION['s']['user']['groups']));
		$columns = array('domain' => 'domain', 'mail_domain' => 'domain', 'web_domain' => "TRIM(LEADING '*.' FROM domain)",
			'dns_soa' => "TRIM(TRAILING '.' FROM origin)", 'dns_slave' => "TRIM(TRAILING '.' FROM origin)");
		foreach($columns as $table => $column) {
			$rec = $app->db->queryOneRecord("SELECT 1 AS found FROM ?? WHERE sys_groupid NOT IN ? AND ($column = ? OR RIGHT(?, CHAR_LENGTH($column) + 1) = CONCAT('.', $column) OR RIGHT($column, ?) = ?)",
				$table, $groups, $name, $name, strlen($name) + 1, '.'.$name);
			if(is_array($rec)) return true;
		}
		return false;
	}

	function onSubmit() {
		global $app, $conf, $wb;

		$this->checkDomainLimit();

		//* A reseller may only assign a record to himself or to one of his sub clients,
		//* so a client group that was sent with the form but may not be used is discarded here.
		if($_SESSION["s"]["user"]["typ"] != 'admin' && isset($this->dataRecord["client_group_id"]) && !$app->auth->is_allowed_client_group_id($this->dataRecord["client_group_id"])) {
			$app->log('User ' . $_SESSION['s']['user']['username'] . ' tried to assign a record to client group ' . $app->functions->intval($this->dataRecord["client_group_id"]) . ' which he is not allowed to use.', LOGLEVEL_WARN);
			unset($this->dataRecord["client_group_id"]);
		}

		if($_SESSION["s"]["user"]["typ"] == 'admin') {
			if ($this->id == 0) {
				/*
				 * We create a new record
				*/
				// Check if the user is empty
				if(isset($this->dataRecord['client_group_id']) && $this->dataRecord['client_group_id'] == 0) {
					$app->tform->errorMessage .= $wb['error_client_group_id_empty'];
				}
				//* make sure that the domain is lowercase
				if(isset($this->dataRecord["domain"])) $this->dataRecord["domain"] = strtolower($this->dataRecord["domain"]);
			}
			else {
				/*
				 * We edit a existing one, but domain name can't be changed
				*/
				$oldData = $app->tform->getDataRecord($this->id);
				$this->dataRecord["domain"] = $oldData["domain"];
			}
		} elseif ($_SESSION["s"]["user"]["typ"] != 'admin' && $app->auth->has_clients($_SESSION['s']['user']['userid'])) {
			if ($this->id == 0) {
				/*
				 * We create a new record
				*/
				// Check if the user is empty
				if(isset($this->dataRecord['client_group_id']) && $this->dataRecord['client_group_id'] == 0) {
					$app->tform->errorMessage .= $wb['error_client_group_id_empty'];
				}
				//* make sure that the domain is lowercase
				if(isset($this->dataRecord["domain"])) $this->dataRecord["domain"] = strtolower($this->dataRecord["domain"]);
				//* resellers can not add a name that belongs to another owner, or a name below or above it
				if(isset($this->dataRecord["domain"]) && $this->nameOfOtherOwner($this->dataRecord["domain"])) {
					$app->tform->errorMessage .= $app->tform->lng('domain_error_unique').'<br />';
				}
			}
			else {
				/*
				 * We edit a existing one, but domain name can't be changed
				*/
				$oldData = $app->tform->getDataRecord($this->id);
				$this->dataRecord["domain"] = $oldData["domain"];
			}
		} else {
			if($this->id > 0) {
				/*
				 * Clients may not edit anything, so we reset the old data
				*/
				$this->dataRecord = $app->tform->getDataRecord($this->id);
			} else {
				/*
				 * clients may not create a new domain
				*/
				$app->error($wb['error_client_can_not_add_domain']);
			}
		}

		$app->tpl->setVar($wb);

		parent::onSubmit();
	}

	function onAfterInsert() {
		global $app, $conf;

		// make sure that the record belongs to the client group and not the admin group when admin inserts it
		// also make sure that the user can not delete domain created by a admin
		//* without a client group (none sent or one that may not be used) the domain keeps the group of the user
		if(isset($this->dataRecord["client_group_id"]) && ($_SESSION["s"]["user"]["typ"] == 'admin' || $app->auth->has_clients($_SESSION['s']['user']['userid']))) {
			$client_group_id = $app->functions->intval($this->dataRecord["client_group_id"]);
			$app->db->query("UPDATE domain SET sys_userid = IF(sys_groupid = ?, sys_userid, ?), sys_groupid = ?, sys_perm_group = 'ru' WHERE domain_id = ?", $client_group_id, $_SESSION['s']['user']['userid'], $client_group_id, $this->id);
		}
	}

	function onAfterUpdate() {
		global $app, $conf;

		// make sure that the record belongs to the client group and not the admin group when admin inserts it
		// also make sure that the user can not delete domain created by a admin
		if(isset($this->dataRecord["client_group_id"])) {
			$client_group_id = $app->functions->intval($this->dataRecord["client_group_id"]);
			$app->db->query("UPDATE domain SET sys_userid = IF(sys_groupid = ?, sys_userid, ?), sys_groupid = ?, sys_perm_group = 'ru' WHERE domain_id = ?", $client_group_id, $_SESSION['s']['user']['userid'], $client_group_id, $this->id);

			//* the records of the name follow the entry; for resellers only the records of the entry's previous owner
			$any_owner = ($_SESSION["s"]["user"]["typ"] == 'admin') ? 1 : 0;
			$old_group = $app->functions->intval($this->oldDataRecord['sys_groupid']);

			$data = new tform_actions();
			$tform = $app->tform;
			$app->tform = new tform();

			$app->tform->loadFormDef("../dns/form/dns_soa.tform.php");
			$data->oldDataRecord = $app->db->queryOneRecord("SELECT * FROM dns_soa WHERE origin = ? AND (? = 1 OR sys_groupid = ?)", $this->dataRecord['domain'].".", $any_owner, $old_group);
			if ($data->oldDataRecord) {
				$data->dataRecord = array_merge($data->oldDataRecord, array('client_group_id' => $this->dataRecord["client_group_id"]));
				$data->id = $data->dataRecord['id'];
				$app->plugin->raiseEvent("dns:dns_soa:on_after_update", $data);
			}

			$app->tform->loadFormDef("../dns/form/dns_slave.tform.php");
			$data->oldDataRecord = $app->db->queryOneRecord("SELECT * FROM dns_slave WHERE origin = ? AND (? = 1 OR sys_groupid = ?)", $this->dataRecord['domain'].".", $any_owner, $old_group);
			if ($data->oldDataRecord) {
				$data->dataRecord = array_merge($data->oldDataRecord, array('client_group_id' => $this->dataRecord["client_group_id"]));
				$data->id = $data->dataRecord['id'];
				$app->plugin->raiseEvent("dns:dns_slave:on_after_update", $data);
			}

			$app->tform->loadFormDef("../mail/form/mail_domain.tform.php");
			$data->oldDataRecord = $app->db->queryOneRecord("SELECT * FROM mail_domain WHERE domain = ? AND (? = 1 OR sys_groupid = ?)", $this->dataRecord['domain'], $any_owner, $old_group);
			if ($data->oldDataRecord) {
				$data->dataRecord = array_merge($data->oldDataRecord, array('client_group_id' => $this->dataRecord["client_group_id"]));
				$data->id = $data->dataRecord['domain_id'];
				$app->plugin->raiseEvent("mail:mail_domain:on_after_update", $data);
			}

			$app->tform->loadFormDef("../sites/form/web_vhost_domain.tform.php");
			$data->oldDataRecord = $app->db->queryOneRecord("SELECT * FROM web_domain WHERE domain = ? AND (? = 1 OR sys_groupid = ?)", $this->dataRecord['domain'], $any_owner, $old_group);
			if ($data->oldDataRecord) {
				$data->dataRecord = array_merge($data->oldDataRecord, array('client_group_id' => $this->dataRecord["client_group_id"]));
				$data->id = $data->dataRecord['domain_id'];
				$app->plugin->raiseEvent("sites:web_vhost_domain:on_after_update", $data);
				//* the website entry first, then the entries of the records that belong to the website, as in the website form
				$app->tform->datalogSave('UPDATE', $data->id, $data->oldDataRecord, $app->db->queryOneRecord("SELECT * FROM web_domain WHERE domain_id = ?", $data->id));
				$app->plugin->raiseEvent("sites:web_vhost_domain:on_after_datalog_save", $data);
			}

			$app->tform = $tform;
		}
	}

}

$page = new page_action;
$page->onLoad();

?>
