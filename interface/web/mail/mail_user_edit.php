<?php
/*
Copyright (c) 2005 - 2009, Till Brehm, projektfarm Gmbh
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

$tform_def_file = "form/mail_user.tform.php";

/******************************************
* End Form configuration
******************************************/

require_once '../../lib/config.inc.php';
require_once '../../lib/app.inc.php';

//* Check permissions for module
$app->auth->check_module_permissions('mail');

// Loading classes
$app->uses('tpl,tform,tform_actions');
$app->load('tform_actions');

class page_action extends tform_actions {


	function onShowNew() {
		global $app, $conf;

		// we will check only users, not admins
		if($_SESSION["s"]["user"]["typ"] == 'user') {
			if(!$app->tform->checkClientLimit('limit_mailbox')) {
				$app->error($app->tform->wordbook["limit_mailbox_txt"]);
			}
			if(!$app->tform->checkResellerLimit('limit_mailbox')) {
				$app->error('Reseller: '.$app->tform->wordbook["limit_mailbox_txt"]);
			}
		}

		parent::onShowNew();
	}

	function onShowEnd() {
		global $app, $conf;

	// Workaround for #5448, accessed via link on quota dashlet.
	$app->tpl->setVar('app_module', 'mail');

		$email = $this->dataRecord["email"];
		$email_parts = explode("@", $email);
		$app->tpl->setVar("email_local_part", $email_parts[0], true);
		$email_parts[1] = $app->functions->idn_decode($email_parts[1]);

		// Getting Domains of the user
		// $sql = "SELECT domain, server_id FROM mail_domain WHERE ".$app->tform->getAuthSQL('r').' ORDER BY domain';
               $sql = "SELECT domain_id, domain, server_id, active, (SELECT server_name FROM server WHERE server.server_id = mail_domain.server_id) AS server_name FROM mail_domain WHERE (".$app->tform->getAuthSQL('r').") AND domain NOT IN (SELECT SUBSTR(source,2) FROM mail_forwarding WHERE type = 'aliasdomain') ORDER BY domain, server_id";
		$domains = $app->db->queryAllRecords($sql);
		$domain_servers = array();
		$domain_select = '';
		if(is_array($domains)) {
			// Prefer the domain on the server of the record, fall back to the first domain with a matching name
			$name_match_id = 0;
			$server_match_id = 0;
			foreach( $domains as $domain) {
				$domain_servers[$domain['domain']][$domain['server_id']] = true;
				if($app->functions->idn_decode($domain['domain']) == @$email_parts[1]) {
					if($name_match_id == 0) $name_match_id = $domain['domain_id'];
					if($server_match_id == 0 && $domain['server_id'] == @$this->dataRecord["server_id"]) $server_match_id = $domain['domain_id'];
				}
			}
			$selected_domain_id = ($server_match_id > 0 ? $server_match_id : $name_match_id);
			foreach( $domains as $domain) {
				$domain_ascii = $domain['domain'];
				$domain['domain'] = $app->functions->idn_decode($domain['domain']);
				$selected = ($domain['domain_id'] == $selected_domain_id)?'SELECTED':'';
				$server_name = (count($domain_servers[$domain_ascii]) > 1 ? ' (' . $app->functions->htmlentities($domain['server_name']) . ')' : '');
				$domain_select .= "<option value='" . $app->functions->intval($domain['domain_id']) . "' data-domain='" . $app->functions->htmlentities($domain['domain']) . "' data-domain-ascii='" . $app->functions->htmlentities($domain_ascii) . "' $selected>" . $app->functions->htmlentities($domain['domain']) . $server_name .
					($domain['active'] == 'n' ? ' (' . $app->lng('inactive') . ')': '') . "</option>\r\n";
			}
		}
		$app->tpl->setVar("email_domain", $domain_select);
		unset($domains);
		unset($domain_select);

		// Get the spamfilter policies for the user
		$tmp_user = $app->db->queryOneRecord("SELECT policy_id FROM spamfilter_users WHERE email = ?", $this->dataRecord["email"]);
		if (isset($_POST['policy'])) $tmp_user['policy_id'] = intval($_POST['policy']);
		$app->uses('custom_datasource');
		$policies = $app->custom_datasource->mail_spamfilter_policies(array(), $this->dataRecord);
		$policy_select = "<option value='0'".(($tmp_user['policy_id'] == 0) ? " SELECTED>":">").$app->tform->lng("inherit_policy")."</option>";
		foreach($policies as $policy_id => $policy_name) {
			$selected = ($policy_id == $tmp_user["policy_id"])?'SELECTED':'';
			$policy_select .= "<option value='$policy_id' $selected>" . $app->functions->htmlentities($policy_name) . "</option>\r\n";
		}
		$app->tpl->setVar("policy", $policy_select);
		unset($policies);
		unset($policy_select);
		unset($tmp_user);

		// Convert quota from Bytes to MB
		if(isset($this->dataRecord["quota"]) && $this->dataRecord["quota"] != -1) $app->tpl->setVar("quota", $this->dataRecord["quota"] / 1024 / 1024);

		// Is autoresponder set?
		if (!empty($this->dataRecord['autoresponder']) && $this->dataRecord['autoresponder'] == 'y') {
			$app->tpl->setVar("ar_active", 'checked="checked"');
		} else {
			$app->tpl->setVar("ar_active", '');
		}

		if($this->dataRecord['autoresponder_subject'] == '') {
			$app->tpl->setVar('autoresponder_subject', $app->tform->lng('autoresponder_subject'));
		} else {
			$app->tpl->setVar('autoresponder_subject', $this->dataRecord['autoresponder_subject'], true);
		}

		$app->uses('getconf');
		$mail_config = $app->getconf->get_global_config('mail');
		if($mail_config["enable_custom_login"] == "y") {
			$app->tpl->setVar("enable_custom_login", 1);
		} else {
			$app->tpl->setVar("enable_custom_login", 0);
		}

		$app->tpl->setVar('mailbox_show_last_access', $mail_config['mailbox_show_last_access']);
		if (!empty($this->dataRecord['last_access'])) {
			$app->tpl->setVar("last_access", date($app->lng('conf_format_dateshort'), $this->dataRecord['last_access']));
		}
		else {
			$app->tpl->setVar("last_access", $app->lng('never_accessed_txt'));
		}

		$csrf_token = $app->auth->csrf_token_get('mail_user_del');
		$app->tpl->setVar('_csrf_id', $csrf_token['csrf_id']);
		$app->tpl->setVar('_csrf_key', $csrf_token['csrf_key']);

		$global_config = $app->getconf->get_global_config();
		$app->tpl->setVar('show_delete_on_forms', $global_config['misc']['show_delete_on_forms']);

		if($this->id > 0) {

			# Fetch current disk usage.
			$app->uses('quota_lib');
			$clientid = $app->db->queryOneRecord('SELECT `client_id` FROM `sys_group` WHERE `groupid` = ?', $this->dataRecord['sys_groupid']);
			$monitor_data = $app->quota_lib->get_mailquota_data($clientid, FALSE, $this->dataRecord['email']);
            if(!empty($monitor_data) && is_array($monitor_data)) {
                if ($this->dataRecord['quota'] != 0 && isset($monitor_data['used'])) {
                    $app->tpl->setVar("used_percentage", round($monitor_data['used'] * 100 / $this->dataRecord['quota']));
                }
                if(isset($monitor_data['used'])) {
                    $app->tpl->setVar('used', $app->functions->formatBytes($monitor_data['used'], 0));
                }
            }

			# Get addresses for this account.
			$addresses = $app->db->queryAllRecords("SELECT source, type FROM mail_forwarding WHERE destination = ? AND ".$app->tform->getAuthSQL('r'), $email);
			$app->tpl->setLoop("mail_addresses", $addresses);
		}


		parent::onShowEnd();
	}

	function onSubmit() {
		global $app, $conf;

		//* The spamfilter policy must be one of the policies of the select field or the policy that is already set
		if(isset($this->dataRecord["policy"])) {
			$app->uses('custom_datasource');
			$policy_id = $app->functions->intval($this->dataRecord["policy"]);
			$policies = $app->custom_datasource->mail_spamfilter_policies(array(), $this->dataRecord);
			if($policy_id != 0 && !isset($policies[$policy_id])) {
				$tmp = ($this->id > 0) ? $app->db->queryOneRecord("SELECT spamfilter_users.policy_id FROM mail_user, spamfilter_users WHERE mail_user.mailuser_id = ? AND spamfilter_users.email = mail_user.email", $this->id) : null;
				if(!is_array($tmp) || $tmp['policy_id'] != $policy_id) $app->tform->errorMessage .= sprintf($app->lng('err_invalid_option'), $app->tform->lng('policy_txt'))."<br />";
				unset($tmp);
			}
			unset($policy_id, $policies);
		}

		if(isset($this->dataRecord["quota"])) {
			if(trim($this->dataRecord["quota"]) !== '' && !is_numeric($this->dataRecord["quota"])) {
				$app->tform->errorMessage .= $app->tform->lng("quota_error_isint")."<br>";
			}
			$this->dataRecord["quota"] = $app->functions->intval($this->dataRecord["quota"]);
		}

		//* The mailbox tab always takes the address from the local part and a mail domain of the user
		if($app->tform->getCurrentTab() == 'mailuser' && (!isset($_POST["email_local_part"]) || !isset($_POST["email_domain"]))) {
			$app->tform->errorMessage .= $app->tform->lng("email_error_isemail")."<br>";
		}

		//* Check if Domain belongs to user
		if(isset($_POST["email_domain"])) {
			$domain = $app->db->queryOneRecord("SELECT server_id, domain FROM mail_domain WHERE domain_id = ? AND ".$app->tform->getAuthSQL('r'), $app->functions->intval($_POST["email_domain"]));
			if(empty($domain["domain"])) $app->tform->errorMessage .= $app->tform->lng("no_domain_perm");
		}

		//* if its an insert, check that the password is not empty
		if($this->id == 0 && $_POST["password"] == '') {
			$app->tform->errorMessage .= $app->tform->lng("error_no_pwd")."<br>";
		}

		//* Check the client limits, if user is not the admin
		if($_SESSION["s"]["user"]["typ"] != 'admin') { // if user is not admin
			// Get the limits of the client
			$client_group_id = $app->functions->intval($_SESSION["s"]["user"]["default_group"]);
			$client = $app->db->queryOneRecord("SELECT limit_mailbox, limit_mailquota, parent_client_id FROM sys_group, client WHERE sys_group.client_id = client.client_id and sys_group.groupid = ?", $client_group_id);


			// Check if the user may add another mailbox.
			if($this->id == 0 && $client["limit_mailbox"] >= 0) {
				$tmp = $app->db->queryOneRecord("SELECT count(mailuser_id) as number FROM mail_user WHERE sys_groupid = ?", $client_group_id);
				if($tmp["number"] >= $client["limit_mailbox"]) {
					$app->tform->errorMessage .= $app->tform->lng("limit_mailbox_txt")."<br>";
				}
				unset($tmp);
			}

			// Check the quota and adjust
			$old_mail_values = @($this->id > 0)?$app->db->queryOneRecord("SELECT * FROM mail_user WHERE mailuser_id = ?", $this->id):array();
			if(isset($_POST["quota"]) && $client["limit_mailquota"] >= 0 && (($app->functions->intval($this->dataRecord["quota"]) * 1024 * 1024 != $old_mail_values['quota']) || ($_POST["quota"] <= 0))) {
				$tmp = $app->db->queryOneRecord("SELECT sum(quota) as mailquota FROM mail_user WHERE mailuser_id != ? AND ".$app->tform->getAuthSQL('u'), $this->id);
				$mailquota = $tmp["mailquota"] / 1024 / 1024;
				$new_mailbox_quota = $app->functions->intval($this->dataRecord["quota"]);
				if(($mailquota + $new_mailbox_quota > $client["limit_mailquota"]) || ($new_mailbox_quota == 0 && $client["limit_mailquota"] != -1)) {
					$max_free_quota = $client["limit_mailquota"] - $mailquota;
					$app->tform->errorMessage .= $app->tform->lng("limit_mailquota_txt").": ".$max_free_quota."<br>";
					// Set the quota field to the max free space
					$this->dataRecord["quota"] = $max_free_quota;
				}
				unset($tmp);
				unset($tmp_quota);
			}

			if($client['parent_client_id'] > 0) {
				// Get the limits of the reseller
				$reseller = $app->db->queryOneRecord("SELECT limit_mailquota, limit_maildomain FROM client WHERE client_id = ?", $client['parent_client_id']);

				//* Check the website quota of the client
				if(isset($_POST["quota"]) && $reseller["limit_mailquota"] >= 0 && $app->functions->intval($this->dataRecord["quota"]) * 1024 * 1024 != $old_mail_values['quota']) {
					$tmp = $app->db->queryOneRecord("SELECT sum(quota) as mailquota FROM mail_user, sys_group, client WHERE mail_user.sys_groupid=sys_group.groupid AND sys_group.client_id=client.client_id AND ? IN (client.parent_client_id, client.client_id) AND mailuser_id != ?", $client['parent_client_id'], $this->id);

					$mailquota = $tmp["mailquota"] / 1024 / 1024;
					$new_mailbox_quota = $app->functions->intval($this->dataRecord["quota"]);
					if(($mailquota + $new_mailbox_quota > $reseller["limit_mailquota"]) || ($new_mailbox_quota == 0 && $reseller["limit_mailquota"] != -1)) {
						$max_free_quota = $reseller["limit_mailquota"] - $mailquota;
						if($max_free_quota < 0) $max_free_quota = 0;
						$app->tform->errorMessage .= $app->tform->lng("limit_mailquota_txt").": ".$max_free_quota."<br>";
						// Set the quota field to the max free space
						$this->dataRecord["quota"] = $max_free_quota;
					}
					unset($tmp);
					unset($tmp_quota);
				}
			}
		} // end if user is not admin


		$app->uses('getconf');
		$mail_config = $app->getconf->get_server_config(!empty($domain["server_id"]) ? $domain["server_id"] : '', 'mail');

		// Set Maildir format
		if ($this->id == 0) {
			$this->dataRecord['maildir_format'] = empty($mail_config['maildir_format']) ? 'maildir' : $mail_config['maildir_format'];
		}
		else {
			// restore Maildir format
			$tmp = $app->db->queryOneRecord("SELECT maildir_format FROM mail_user WHERE mailuser_id = ".$app->functions->intval($this->id));
			$this->dataRecord['maildir_format'] = $tmp['maildir_format'];
		}

		//* compose the email field
		if(isset($_POST["email_local_part"]) && isset($_POST["email_domain"])) {
			// Sanitize and validate email local part to prevent injection attacks
			$email_local_part = trim($_POST["email_local_part"]);
			
			// Remove any HTML tags
			$email_local_part = strip_tags($email_local_part);
			
			// Validate email local part format (RFC 5321 compliant)
			// Allow: letters, numbers, and special chars: . _ - + (but not at start/end)
			if(!preg_match('/^[a-zA-Z0-9]([a-zA-Z0-9._+-]*[a-zA-Z0-9])?$/', $email_local_part)) {
				$email_local_part = '';
			}
			
			$this->dataRecord["email"] = strtolower($email_local_part."@".$domain["domain"]);
			
			// Additional validation: verify the complete email address is valid
			if(!filter_var($this->dataRecord["email"], FILTER_VALIDATE_EMAIL)) {				$app->tform->errorMessage .= $app->tform->lng("email_error_isemail")."<br>";
				$this->dataRecord["email"] = '';
			}

			// Set the server id of the mailbox = server ID of mail domain.
			$this->dataRecord["server_id"] = $domain["server_id"];

			unset($this->dataRecord["email_local_part"]);
			unset($this->dataRecord["email_domain"]);

			// Convert quota from MB to Bytes
			if(isset($this->dataRecord["quota"]) && $this->dataRecord["quota"] != -1) $this->dataRecord["quota"] = $this->dataRecord["quota"] * 1024 * 1024;

			// setting Maildir, Homedir, UID and GID
			$maildir = str_replace("[domain]", $domain["domain"], $mail_config["maildir_path"]);
			$maildir = str_replace("[localpart]", strtolower($email_local_part), $maildir);
			$this->dataRecord["maildir"] = $maildir;
			$this->dataRecord["homedir"] = $mail_config["homedir_path"];

			// Will be overwritten by mail_plugin
			if ($mail_config["mailbox_virtual_uidgid_maps"] == 'y') {
				$this->dataRecord['uid'] = -1;
				$this->dataRecord['gid'] = -1;
			} else {
				$this->dataRecord['uid'] = intval($mail_config["mailuser_uid"]);
				$this->dataRecord['gid'] = intval($mail_config["mailuser_gid"]);
			}

			//* Check if there is no alias or forward with this address
			$tmp = $app->db->queryOneRecord("SELECT count(forwarding_id) as number FROM mail_forwarding WHERE active = 'y' AND source = ?", $this->dataRecord["email"]);
			if($tmp['number'] > 0) $app->tform->errorMessage .= $app->tform->lng("duplicate_alias_or_forward_txt")."<br>";
			unset($tmp);

		}

		$sys_config = $app->getconf->get_global_config('mail');
		if($sys_config["enable_custom_login"] == "y") {
			if(!isset($_POST["login"]) || $_POST["login"] == '') $this->dataRecord["login"] = $this->dataRecord["email"];
			elseif(strpos($_POST["login"], '@') !== false && $_POST["login"] != $this->dataRecord["email"]) $app->tform->errorMessage .= $app->tform->lng("error_login_email_txt")."<br>";
		} else {
			$this->dataRecord["login"] = isset($this->dataRecord["email"]) ? $this->dataRecord["email"] : '';
		}
		//* if autoresponder checkbox not selected, do not save dates
		if (!isset($_POST['autoresponder'])) {
			$this->dataRecord['autoresponder_start_date'] = '';
			$this->dataRecord['autoresponder_end_date'] = '';
		}

		if($this->id > 0) $app->tform->stored_values = array_intersect_key((array)$app->tform->getDataRecord($this->id), array_flip($app->tform->formDef['keep_stored_values']));

		parent::onSubmit();
	}

	function onAfterInsert() {
		global $app, $conf;

		// Set the domain owner as mailbox owner
		$domain = $app->db->queryOneRecord("SELECT sys_groupid, server_id FROM mail_domain WHERE domain_id = ? AND ".$app->tform->getAuthSQL('r'), $app->functions->intval($_POST["email_domain"]));
		$app->db->query("UPDATE mail_user SET sys_groupid = ? WHERE mailuser_id = ?", $domain["sys_groupid"], $this->id);

		// Spamfilter policy
		$policy_id = $app->functions->intval($this->dataRecord["policy"]);
		$tmp_user = $app->db->queryOneRecord("SELECT id, policy_id FROM spamfilter_users WHERE email = ?", $this->dataRecord["email"]);
		if($tmp_user["id"] > 0) {
			// There is already a record that we will update
			if($policy_id != $tmp_user['policy_id']) {
				$app->db->datalogUpdate('spamfilter_users', array("policy_id" => $policy_id), 'id', $tmp_user["id"]);
			}
		} else {
			// We create a new record
			$insert_data = array(
				"sys_userid" => $_SESSION["s"]["user"]["userid"],
				"sys_groupid" => $domain["sys_groupid"],
				"sys_perm_user" => 'riud',
				"sys_perm_group" => 'riud',
				"sys_perm_other" => '',
				"server_id" => $domain["server_id"],
				"priority" => 7,
				"policy_id" => $policy_id,
				"email" => $this->dataRecord["email"],
				"fullname" => $app->functions->idn_decode($this->dataRecord["email"]),
				"local" => 'Y'
			);
			$app->db->datalogInsert('spamfilter_users', $insert_data, 'id');
		}


		// Set the fields for dovecot
		if(isset($this->dataRecord["email"])) {
			$disableimap = ($this->dataRecord["disableimap"]) ? 'y' : 'n';
			$disablepop3 = ($this->dataRecord["disablepop3"]) ? 'y' : 'n';
			$disablesmtp = ($this->dataRecord["disablesmtp"]) ? 'y' : 'n';
			$disabledeliver = ($this->dataRecord["disabledeliver"]) ? 'y' : 'n';

			$sql = "UPDATE mail_user SET disableimap = ?, disablesieve = ?, disablepop3 = ?, disablesmtp = ?, disabledeliver = ?, disablelda = ?, disablelmtp = ? WHERE mailuser_id = ?";
			$app->db->query($sql, $disableimap, $disableimap, $disablepop3, $disablesmtp, $disabledeliver, $disabledeliver, $disabledeliver, $this->id);
		}
	}

	function onAfterUpdate() {
		global $app, $conf;

		// Set the domain owner as mailbox owner
		if(isset($_POST["email_domain"])) {
			$domain = $app->db->queryOneRecord("SELECT sys_groupid, server_id FROM mail_domain WHERE domain_id = ? AND ".$app->tform->getAuthSQL('r'), $app->functions->intval($_POST["email_domain"]));
			$app->db->query("UPDATE mail_user SET sys_groupid = ? WHERE mailuser_id = ?", $domain["sys_groupid"], $this->id);
		}

		// Set the fields for dovecot
		if(isset($this->dataRecord["email"])) {
			$disableimap = (isset($this->dataRecord["disableimap"]) && $this->dataRecord["disableimap"]) ? 'y' : 'n';
			$disablepop3 = (isset($this->dataRecord["disablepop3"]) && $this->dataRecord["disablepop3"]) ? 'y' : 'n';
			$disablesmtp = (isset($this->dataRecord["disablesmtp"]) && $this->dataRecord["disablesmtp"]) ? 'y' : 'n';
			$disabledeliver = (isset($this->dataRecord["disabledeliver"]) && $this->dataRecord["disabledeliver"]) ? 'y' : 'n';

			$sql = "UPDATE mail_user SET disableimap = ?, disablesieve = ?, `disablesieve-filter` = ?, disablepop3 = ?, disablesmtp = ?, disabledeliver = ?, disablelda = ?, disablelmtp = ? WHERE mailuser_id = ?";
			$app->db->query($sql, $disableimap, $disableimap, $disableimap, $disablepop3, $disablesmtp, $disabledeliver, $disabledeliver, $disabledeliver, $this->id);
		}

		// Spamfilter policy
		$policy_id = $app->functions->intval($this->dataRecord["policy"]);
		$skip_spamfilter_users_update = false;

		//** Handle email address change
		if(isset($this->dataRecord['email']) && $this->oldDataRecord['email'] != $this->dataRecord['email']) {
			//** Update spamfilter_users and spamfilter_wblist
			$tmp_olduser = $app->db->queryOneRecord("SELECT id,fullname FROM spamfilter_users WHERE email = ?", $this->oldDataRecord['email']);
			if($tmp_olduser["id"] > 0) {
				$tmp_newuser = $app->db->queryOneRecord("SELECT id FROM spamfilter_users WHERE email = ?", $this->dataRecord['email']);
				if($tmp_newuser['id'] > 0) {
					// There is a spamfilter_users for both old and new email, we'll update old wblist entries
					$update_data = array(
						'rid' => $tmp_newuser['id'],
					);
					if (isset($domain['sys_groupid'])) {
						$update_data['sys_groupid'] = $domain['sys_groupid'];
					}
					$tmp_wblist = $app->db->queryAllRecords("SELECT wblist_id FROM spamfilter_wblist WHERE rid = ?", $tmp_olduser['id']);
					foreach ($tmp_wblist as $tmp) {
						$app->db->datalogUpdate('spamfilter_wblist', $update_data, 'wblist_id', $tmp['wblist_id']);
					}

					// now delete old spamfilter_users entry
					$app->db->datalogDelete('spamfilter_users', 'id', $tmp_olduser['id']);

					// we update spamfilter_users for new id below
				} else {
					$update_data = array(
						'email' => $this->dataRecord['email'],
						'policy_id' => $policy_id,
					);
					if (isset($domain['sys_groupid'])) {
						$update_data['sys_groupid'] = $domain['sys_groupid'];
					}
					if($tmp_olduser['fullname'] == $app->functions->idn_decode($this->oldDataRecord['email'])) {
						$update_data['fullname'] = $app->functions->idn_decode($this->dataRecord['email']);
					}
					$app->db->datalogUpdate('spamfilter_users', $update_data, 'id', $tmp_olduser['id']);
					$skip_spamfilter_users_update = true;
				}
			}

			//* Update the aliases
			$forwardings = $app->db->queryAllRecords("SELECT * FROM mail_forwarding WHERE destination LIKE ?", '%'.$this->oldDataRecord['email'].'%');
			if(is_array($forwardings)) {
				foreach($forwardings as $rec) {
					//* replace the old address in the list of targets, keep the other targets
					$targets = preg_split('/[,;\s]+/', trim($rec['destination']));
					if(!in_array(strtolower($this->oldDataRecord['email']), array_map('strtolower', $targets), true)) continue;
					foreach($targets as $key => $target) {
						if(strtolower($target) == strtolower($this->oldDataRecord['email'])) $targets[$key] = $this->dataRecord['email'];
					}
					$destination = implode(', ', array_unique($targets));
					$update_data = array(
						'destination' => $destination,
					);
					$app->db->datalogUpdate('mail_forwarding', $update_data, 'forwarding_id', $rec['forwarding_id']);
				}
			}

			//* Update the fetchmail accounts
			$mailgets = $app->db->queryAllRecords("SELECT mailget_id FROM mail_get WHERE destination = ?", $this->oldDataRecord['email']);
			if(is_array($mailgets)) {
				foreach($mailgets as $rec) {
					$app->db->datalogUpdate('mail_get', array('destination' => $this->dataRecord['email']), 'mailget_id', $rec['mailget_id']);
				}
			}

		} // end if email addess changed

		$tmp_user = $app->db->queryOneRecord("SELECT id FROM spamfilter_users WHERE email = ?", $this->dataRecord['email']);
		if($tmp_user["id"] > 0) {
			// There is already a record that we will update
			if(!$skip_spamfilter_users_update) {
				$update_data = array(
					'policy_id' => $policy_id,
				);
				if (isset($domain['sys_groupid'])) {
					$update_data['sys_groupid'] = $domain['sys_groupid'];
				}
				$app->db->datalogUpdate('spamfilter_users', $update_data, 'id', $tmp_user['id']);
			}
		} else {
			// We create a new record
			$insert_data = array(
				"sys_userid" => $_SESSION["s"]["user"]["userid"],
				"sys_groupid" => $domain["sys_groupid"],
				"sys_perm_user" => 'riud',
				"sys_perm_group" => 'riud',
				"sys_perm_other" => '',
				"server_id" => $domain["server_id"],
				"priority" => 7,
				"policy_id" => $policy_id,
				"email" => $this->dataRecord["email"],
				"fullname" => $app->functions->idn_decode($this->dataRecord["email"]),
				"local" => 'Y'
			);
			$app->db->datalogInsert('spamfilter_users', $insert_data, 'id');
		}

	}

}

$app->tform_actions = new page_action;
$app->tform_actions->onLoad();

