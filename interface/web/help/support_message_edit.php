<?php

//* Set the path to the form definition file.
$tform_def_file = 'form/support_message.tform.php';

//* include the basic application and configuration files
require_once '../../lib/config.inc.php';
require_once '../../lib/app.inc.php';

//* Check permissions for module
$app->auth->check_module_permissions('help');

//* Loading the templating and form classes
$app->uses('tpl,tform,tform_actions');
$app->load('tform_actions');

//* Creating a class page_action that extends the tform_actions base class
class page_action extends tform_actions {

	private $mail_recipient = array();
	private $mail_sender = array();

	//* Custom onSubmit Event handler
	function onSubmit()
	{
		global $app, $conf;

		//* If the current user is not the admin user
		if($_SESSION['s']['user']['typ'] != 'admin') {
			//* Set the admin as recipient
			$this->dataRecord['recipient_id'] = 1;
		}

		//* Set the sender_id field to the ID of the current user
		$this->dataRecord['sender_id'] = $_SESSION['s']['user']['userid'];

		//* Get the email addresses of recipient and sender, the mails are sent after the message is saved
		$this->mail_recipient = $this->get_mail_addresses($this->dataRecord['recipient_id']);
		$this->mail_sender = $this->get_mail_addresses($this->dataRecord['sender_id']);
		foreach(array($this->mail_recipient['email'], $this->mail_recipient['from'], $this->mail_sender['email'], $this->mail_sender['from']) as $email) {
			if($email != '' && !$this->is_valid_email($email)) {
				$app->tform->errorMessage .= $app->tform->lng("recipient_or_sender_email_address_not_valid_txt")."<br />";
				break;
			}
		}

		//* call the onSubmit function of the parent class
		parent::onSubmit();
	}

	//* Email addresses of a user: client users use the client address, admin users the system mail settings
	private function get_mail_addresses($userid)
	{
		global $app;

		$user = $app->db->queryOneRecord("SELECT sys_user.client_id, client.email FROM sys_user LEFT JOIN client ON client.client_id = sys_user.client_id WHERE sys_user.userid = ?", $userid);
		if(is_array($user) && $user['client_id'] > 0) {
			return array('is_client' => true, 'email' => (string)$user['email'], 'from' => (string)$user['email'], 'reply_to' => '');
		}

		$app->uses('ini_parser,getconf');
		$system_config_mail_settings = $app->getconf->get_global_config('mail');
		$email = (string)$system_config_mail_settings['admin_mail'];
		//* Mails of the admin are sent from the server sender address, the administrators
		//* contact address is used as reply address and stays the recipient of the
		//* confirmation mail, see #7028
		$from = (!empty($system_config_mail_settings['server_sender_mail']) ? $system_config_mail_settings['server_sender_mail'] : $email);
		$reply_to = ($email != '' && $email != $from) ? $email : '';
		return array('is_client' => false, 'email' => $email, 'from' => $from, 'reply_to' => $reply_to);
	}

	private function is_valid_email($email)
	{
		return (bool)preg_match('/^\w+[\w\.\-\+]*\w{0,}@\w+[\w.-]*\.[a-z\-]{2,10}$/i', $email);
	}

	//* Sends the message to the recipient and a confirmation to the sender, a mail without address is skipped
	private function send_mails()
	{
		global $app;

		$recipient = $this->mail_recipient;
		$sender = $this->mail_sender;
		$subject = $app->tform->lng('support_request_subject_txt').': '.$this->dataRecord['subject'];
		$text = "\n\n".$app->tform->lng('message_txt').": \"".$this->dataRecord['message']."\"";
		//* panel link from the server name and port, nginx passes the server name "_"
		$https = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] == 'on';
		$host = (isset($_SERVER['SERVER_NAME']) && $_SERVER['SERVER_NAME'] != '' && $_SERVER['SERVER_NAME'] != '_') ? $_SERVER['SERVER_NAME'] : preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST']);
		$port = (int)$_SERVER['SERVER_PORT'];
		$text .= "\n\nISPConfig: ".($https ? 'https://' : 'http://').$host.($port == ($https ? 443 : 80) ? '' : ':'.$port);

		if($recipient['email'] != '' && $sender['from'] != '') {
			$message = $app->tform->lng($recipient['is_client'] ? 'answer_to_support_request_txt' : 'support_request_txt').$text;
			$app->functions->mail($recipient['email'], $subject, $message, $sender['from'], '', 'application/pdf', '', '', '', '', $sender['reply_to']);
		}

		if($sender['email'] != '' && $recipient['from'] != '') {
			$confirmation_message = $app->tform->lng($sender['is_client'] ? 'support_request_sent_txt' : 'answer_to_support_request_sent_txt').$text;
			$app->functions->mail($sender['email'], $subject, $confirmation_message, $recipient['from'], '', 'application/pdf', '', '', '', '', $recipient['reply_to']);
		}
	}

	//* Custom onShow Event handler
	function onShow()
	{
		global $app, $conf;

		//* We do not want that messages get edited, so we switch to a
		//*  read only template  if a existing message is loaded
		if($this->id > 0) {
			$app->tform->formDef['tabs']['message']['template'] = 'templates/support_message_view.htm';
			$record = $app->db->queryOneRecord("SELECT * FROM support_message WHERE support_message_id = ?", $this->id);
			if ($record['tstamp'] > 0) {
				// is value int?
				if (preg_match("/^[0-9]+[\.]?[0-9]*$/", $record['tstamp'], $p)) {
					$record['tstamp'] = date($app->lng('conf_format_datetime'), $record['tstamp']);
				} else {
					$record['tstamp'] = date($app->lng('conf_format_datetime'), strtotime($record['tstamp']));
				}
			}
			$app->tpl->setVar("date", $record['tstamp']);
			//die(print_r($this->dataRecord));
		}

		//* call the onShow function of the parent class
		parent::onShow();
	}

	function onAfterInsert()
	{
		global $app, $conf;

		if($_SESSION['s']['user']['typ'] == 'admin') {
			$app->db->query("UPDATE support_message SET sys_userid = ? WHERE support_message_id = ?", $this->dataRecord['recipient_id'], $this->id);
		}

		$this->send_mails();

	}

}

//* Create the new page object
$page = new page_action();

//* Start the page rendering and action handling
$page->onLoad();

?>
