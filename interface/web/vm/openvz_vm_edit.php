<?php
/*
Copyright (c) 2005 - 2010, Till Brehm, projektfarm Gmbh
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

$tform_def_file = "form/openvz_vm.tform.php";

/******************************************
* End Form configuration
******************************************/

require_once '../../lib/config.inc.php';
require_once '../../lib/app.inc.php';

//* Check permissions for module
$app->auth->check_module_permissions('vm');

// Loading classes
$app->uses('tpl,tform');
$app->load('tform_actions');

class page_action extends tform_actions {

	function onShowNew() {
		global $app, $conf;

		// we will check only users, not admins
		if($_SESSION["s"]["user"]["typ"] == 'user') {
			if(!$app->tform->checkClientLimit('limit_openvz_vm')) {
				$app->error($app->tform->wordbook["limit_openvz_vm_txt"]);
			}
			if(!$app->tform->checkResellerLimit('limit_openvz_vm')) {
				$app->error('Reseller: '.$app->tform->wordbook["limit_openvz_vm_txt"]);
			}
		}

		parent::onShowNew();
	}

	function onShowEnd() {
		global $app, $conf;

		//* Reseller: If the logged in user is not admin and has sub clients (is a rseller)
		if($_SESSION["s"]["user"]["typ"] != 'admin' && $app->auth->has_clients($_SESSION['s']['user']['userid'])) {

			//* Get the limits of the client
			$client_group_id = $_SESSION["s"]["user"]["default_group"];
			$client = $app->db->queryOneRecord("SELECT client.client_id, client.contact_name, client.limit_openvz_vm_template_id, CONCAT(IF(client.company_name != '', CONCAT(client.company_name, ' :: '), ''), client.contact_name, ' (', client.username, IF(client.customer_no != '', CONCAT(', ', client.customer_no), ''), ')') as contactname, sys_group.name FROM sys_group, client WHERE sys_group.client_id = client.client_id and sys_group.groupid = ?", $client_group_id);
			$client = $app->functions->htmlentities($client);

			//* Fill the client select field
			$sql = "SELECT sys_group.groupid, sys_group.name, CONCAT(IF(client.company_name != '', CONCAT(client.company_name, ' :: '), ''), client.contact_name, ' (', client.username, IF(client.customer_no != '', CONCAT(', ', client.customer_no), ''), ')') as contactname FROM sys_group, client WHERE sys_group.client_id = client.client_id AND client.parent_client_id = ? ORDER BY client.company_name, client.contact_name, sys_group.name";
			$records = $app->db->queryAllRecords($sql, $client['client_id']);
			$records = $app->functions->htmlentities($records);
			$tmp = $app->db->queryOneRecord("SELECT groupid FROM sys_group WHERE client_id = ?", $client['client_id']);
			//* Groups that the select field offers: the reseller himself and his sub clients.
			$client_group_ids = array($tmp['groupid']);
			if(is_array($records)) {
				foreach($records as $rec) $client_group_ids[] = $rec['groupid'];
			}
			$selected_client_group_id = $app->auth->get_selected_client_group_id($this->dataRecord, $client_group_ids, 'openvz_vm', 'vm_id', $this->id);
			$selected = ($tmp['groupid'] == $selected_client_group_id)?'SELECTED':'';
			$client_select = '<option value="'.$tmp['groupid'].'" '.$selected.'>'.$client['contactname'].'</option>';
			if(is_array($records)) {
				foreach( $records as $rec) {
					$selected = ($rec["groupid"] == $selected_client_group_id)?'SELECTED':'';
					$client_select .= "<option value='$rec[groupid]' $selected>" . $app->functions->htmlentities($rec['contactname']) . "</option>\r\n";
				}
			}
			$app->tpl->setVar("client_group_id", $client_select);

			//* Admin: If the logged in user is admin
		} elseif($_SESSION["s"]["user"]["typ"] == 'admin') {

			//* Fill the client select field
			$sql = "SELECT sys_group.groupid, sys_group.name, CONCAT(IF(client.company_name != '', CONCAT(client.company_name, ' :: '), ''), client.contact_name, ' (', client.username, IF(client.customer_no != '', CONCAT(', ', client.customer_no), ''), ')') as contactname FROM sys_group, client WHERE sys_group.client_id = client.client_id AND sys_group.client_id > 0 ORDER BY client.company_name, client.contact_name, sys_group.name";
			$clients = $app->db->queryAllRecords($sql);
			$clients = $app->functions->htmlentities($clients);
			$client_group_ids = array();
			if(is_array($clients)) {
				foreach($clients as $rec) $client_group_ids[] = $rec['groupid'];
			}
			$selected_client_group_id = $app->auth->get_selected_client_group_id($this->dataRecord, $client_group_ids, 'openvz_vm', 'vm_id', $this->id);
			$client_select = "<option value='0'></option>";
			if(is_array($clients)) {
				foreach( $clients as $client) {
					$selected = ($client["groupid"] == $selected_client_group_id)?'SELECTED':'';
					$client_select .= "<option value='$client[groupid]' $selected>" . $app->functions->htmlentities($client['contactname']) . "</option>\r\n";
				}
			}
			$app->tpl->setVar("client_group_id", $client_select);

		}

		//* Additional IPs: the free IPs and the additional IPs of the virtual server, the ones it uses are checked
		$app->uses('custom_datasource');
		$record = $this->dataRecord;
		$record['vm_id'] = $this->id;
		$additional_ips = $app->custom_datasource->vm_openvz_vm_additional_ips(array(), $record);
		$used_ips = array();
		$tmp = $app->db->queryAllRecords("SELECT ip_address FROM openvz_ip WHERE vm_id = ? AND additional = 'y'", $this->id);
		if(is_array($tmp)) {
			foreach($tmp as $rec) $used_ips[] = $rec['ip_address'];
		}
		$temp = '';
		$idx = 0;
		foreach ($additional_ips as $ip) {
			$temp .= "<input type='hidden' id='id".$idx."' name='additional_ip[".$idx."]' name='additional_ip[".$idx."]'  value='0'>";
			$used = in_array($ip, $used_ips)?'CHECKED':'';
			$temp .= "<input type='checkbox' value='".$app->functions->htmlentities($ip)."' id='id".$idx."' name='additional_ip[".$idx."]' ".$used.">   ".$app->functions->htmlentities($ip)."<br>";
			$idx++;
		}
		$app->tpl->setVar("additional_ip", $temp);
		unset($used);
		unset($temp);
		unset($tmp);
		unset($used_ips);
		unset($additional_ips);

		if($this->id > 0) {
			//* we are editing a existing record
			$app->tpl->setVar("edit_disabled", 1);
			$app->tpl->setVar("server_id_value", $this->dataRecord["server_id"], true);
			$app->tpl->setVar("ostemplate_id_value", $this->dataRecord["ostemplate_id"], true);
		} else {
			$app->tpl->setVar("edit_disabled", 0);
		}

		// Datepicker
		$date_format = $app->lng('conf_format_dateshort');
		$trans = array("d" => "dd", "m" => "mm", "Y" => "yy");
		$date_format = strtr($date_format, $trans);
		$app->tpl->setVar("date_format", $date_format);
		$app->tpl->setVar("conf_format_datetime_js", strtr($app->lng('conf_format_dateshort'), array('d' => 'dd', 'm' => 'mm', 'Y' => 'yyyy', 'y' => 'yy', 'H' => 'hh', 'h' => 'HH', 'i' => 'ii')));

		$app->tpl->setVar("daynamesmin_su", $app->lng('daynamesmin_su'));
		$app->tpl->setVar("daynamesmin_mo", $app->lng('daynamesmin_mo'));
		$app->tpl->setVar("daynamesmin_tu", $app->lng('daynamesmin_tu'));
		$app->tpl->setVar("daynamesmin_we", $app->lng('daynamesmin_we'));
		$app->tpl->setVar("daynamesmin_th", $app->lng('daynamesmin_th'));
		$app->tpl->setVar("daynamesmin_fr", $app->lng('daynamesmin_fr'));
		$app->tpl->setVar("daynamesmin_sa", $app->lng('daynamesmin_sa'));

		$app->tpl->setVar("daynames_sunday", $app->lng('daynames_sunday'));
		$app->tpl->setVar("daynames_monday", $app->lng('daynames_monday'));
		$app->tpl->setVar("daynames_tuesday", $app->lng('daynames_tuesday'));
		$app->tpl->setVar("daynames_wednesday", $app->lng('daynames_wednesday'));
		$app->tpl->setVar("daynames_thursday", $app->lng('daynames_thursday'));
		$app->tpl->setVar("daynames_friday", $app->lng('daynames_friday'));
		$app->tpl->setVar("daynames_saturday", $app->lng('daynames_saturday'));

		$app->tpl->setVar("monthnamesshort_jan", $app->lng('monthnamesshort_jan'));
		$app->tpl->setVar("monthnamesshort_feb", $app->lng('monthnamesshort_feb'));
		$app->tpl->setVar("monthnamesshort_mar", $app->lng('monthnamesshort_mar'));
		$app->tpl->setVar("monthnamesshort_apr", $app->lng('monthnamesshort_apr'));
		$app->tpl->setVar("monthnamesshort_may", $app->lng('monthnamesshort_may'));
		$app->tpl->setVar("monthnamesshort_jun", $app->lng('monthnamesshort_jun'));
		$app->tpl->setVar("monthnamesshort_jul", $app->lng('monthnamesshort_jul'));
		$app->tpl->setVar("monthnamesshort_aug", $app->lng('monthnamesshort_aug'));
		$app->tpl->setVar("monthnamesshort_sep", $app->lng('monthnamesshort_sep'));
		$app->tpl->setVar("monthnamesshort_oct", $app->lng('monthnamesshort_oct'));
		$app->tpl->setVar("monthnamesshort_nov", $app->lng('monthnamesshort_nov'));
		$app->tpl->setVar("monthnamesshort_dec", $app->lng('monthnamesshort_dec'));

		$app->tpl->setVar("datepicker_nextText", $app->lng('datepicker_nextText'));
		$app->tpl->setVar("datepicker_prevText", $app->lng('datepicker_prevText'));

		parent::onShowEnd();
	}

	function onSubmit() {
		global $app, $conf;

		//* A reseller may only assign a record to himself or to one of his sub clients,
		//* so a client group that was sent with the form but may not be used is discarded here.
		if($_SESSION["s"]["user"]["typ"] != 'admin' && isset($this->dataRecord["client_group_id"]) && !$app->auth->is_allowed_client_group_id($this->dataRecord["client_group_id"])) {
			$app->log('User ' . $_SESSION['s']['user']['username'] . ' tried to assign a record to client group ' . $app->functions->intval($this->dataRecord["client_group_id"]) . ' which he is not allowed to use.', LOGLEVEL_WARN);
			unset($this->dataRecord["client_group_id"]);
		}

		//* Clients may not set the client_group_id, so we unset them if user is not a admin and the client is not a reseller
		if($_SESSION["s"]["user"]["typ"] != 'admin' && !$app->auth->has_clients($_SESSION['s']['user']['userid'])) unset($this->dataRecord["client_group_id"]);

		//* Only the admin selects the server, an existing virtual server stays on its server, a new one is created on the server of the offered IPs
		if($_SESSION["s"]["user"]["typ"] != 'admin') {
			if($this->id > 0) {
				$tmp = $app->db->queryOneRecord("SELECT server_id FROM openvz_vm WHERE vm_id = ?", $this->id);
			} else {
				$tmp = $app->db->queryOneRecord("SELECT server_id FROM server WHERE vserver_server = 1 AND mirror_server_id = 0 ORDER BY server_name LIMIT 0,1");
			}
			$this->dataRecord["server_id"] = is_array($tmp) ? $app->functions->intval($tmp['server_id']) : 0;
			unset($tmp);
		}

		//* The additional IPs tab is only shown to the admin, each value must be 0 (not selected) or one of the IPs of the tab
		if($_SESSION["s"]["user"]["typ"] != 'admin') unset($this->dataRecord["additional_ip"]);
		if(isset($this->dataRecord["additional_ip"])) {
			$app->uses('custom_datasource');
			$record = $this->dataRecord;
			$record['vm_id'] = $this->id;
			$additional_ips = $app->custom_datasource->vm_openvz_vm_additional_ips(array(), $record);
			$values = is_array($this->dataRecord["additional_ip"]) ? $this->dataRecord["additional_ip"] : array(null);
			foreach($values as $ip) {
				if(!is_string($ip) || ($ip !== '0' && !isset($additional_ips[$ip]))) {
					$app->tform->errorMessage .= sprintf($app->lng('err_invalid_option'), $app->tform->lng('additional_ip_txt'))."<br />";
					break;
				}
			}
			unset($record, $additional_ips, $values);
		}

		if($this->id > 0) $app->tform->stored_values = array_intersect_key((array)$app->tform->getDataRecord($this->id), array_flip($app->tform->formDef['keep_stored_values']));

		parent::onSubmit();
	}

}

$page = new page_action;
$page->onLoad();

?>
