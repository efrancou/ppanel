<?php

/*
Copyright (c) 2024, Herman van Rink, Initfour websolutions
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

class cronjob_mailbox_stats_hourly extends cronjob {

	// job schedule
	protected $_schedule = '0 * * * *';
	protected $mailbox_traffic = array();
	protected $mail_boxes = array();
	protected $mail_rewrites = array();

	private $_tools = null;
	protected $state_file = '/usr/local/ispconfig/server/temp/mailbox_stats_hourly.state';

	/* this function is optional if it contains no custom code */
	public function onPrepare() {
		global $app;

		parent::onPrepare();
	}

	/* this function is optional if it contains no custom code */
	public function onBeforeRun() {
		global $app;

		return parent::onBeforeRun();
	}

	public function onRunJob() {
		global $app, $conf;

		// Skip if no last access info needs to be shown.
		$mail_config = $app->getconf->get_global_config('mail');
		if (!isset($mail_config['mailbox_show_last_access']) || $mail_config['mailbox_show_last_access'] != 'y') {
			return;
		}

		$sql = "SELECT mailuser_id FROM mail_user WHERE server_id = ?";
		$records = $app->db->queryAllRecords($sql, $conf['server_id']);
		if(count($records) > 0) {
			$this->update_last_mail_login();
		}

		parent::onRunJob();
	}

	/* this function is optional if it contains no custom code */
	public function onAfterRun() {
		global $app;

		parent::onAfterRun();
	}

	// Parse the dovecot/postfix logs to update the last login time for mail_user's.
	private function update_last_mail_login() {
		global $app, $conf;

		// used for all monitor cronjobs
		$app->load('monitor_tools');
		$this->_tools = new monitor_tools();

		list($logfile, $journalmatch) = $this->_tools->getLogSource('log_mail');
		$fp = false;
		if ($logfile != '') {
			$fp = @fopen($logfile, 'r');
			if ($fp) {
				//* only the lines that were added since the last run are read
				$state = @json_decode((string)@file_get_contents($this->state_file), true);
				$stat = fstat($fp);
				if(is_array($state) && isset($state['inode'], $state['offset']) && $state['inode'] == $stat['ino'] && $state['offset'] <= $stat['size']) fseek($fp, $state['offset']);
				$offset = ftell($fp);
			}
		} elseif ($journalmatch != '') {
			//* the job runs every hour
			$fp = popen('journalctl --no-pager --since=-1h ' . escapeshellcmd($journalmatch), 'r');
		}
		if (!$fp) return;

		$updatedUsers = [];

		//* syslog time (RFC 3339 or classic) and host at the start of the line, followed by the program tag
		$prefix = '^(?:\S+|\w{3}\s+\d+\s+[\d:]+)\s+\S+\s+';

		// Loop over all lines.
		while ($line = fgets($fp)) {
			if ($logfile != '') {
				//* a line that is still being written is read in the next run
				if(substr($line, -1) != "\n") break;
				$offset += strlen($line);
			}
			$matches = [];
			// Match pop3/imap logins of dovecot, or alternately smtp logins of the postfix smtpd.
			if (preg_match('/'.$prefix.'dovecot(?:\[\d+\])?: (?:imap|pop3)-login: (?:Login|Logged in): user=<([\w.@-]+)>/', $line, $matches)
					|| preg_match('/'.$prefix.'postfix(?:\/[\w.-]+)*\/smtpd\[\d+\]: \w+: client=\S+, sasl_method=\w+, sasl_username=([\w.@-]+)/', $line, $matches)) {
				$updatedUsers[] = $matches[1];

				/**
					Example log messages for pattern testing:
					From Debian 12/dovecot 2.3
					[date/time] server1 dovecot: imap-login: Login: user=<user@example.com>, method=PLAIN, rip=192.0.2.10, lip=192.0.2.42, mpid=3340551, TLS, session=<I9DKcgxL24KwedgB>

					From Debian 13/dovecot 2.4:
					[date/time]	server1 dovecot: imap-login: Logged in: user=<user@example.com>, method=PLAIN, rip=2001:db8::1:10, lip=2001:db8::1:42, mpid=42, TLS, session=<SWiT3r1LEe3mAxAfDAoUDQAAAAUAAAAF>
				 */
			}
		}

		if ($logfile != '') {
			fclose($fp);
			$app->system->file_put_contents($this->state_file, json_encode(array('inode' => $stat['ino'], 'offset' => $offset)));
		} else {
			pclose($fp);
		}

		$uniqueUsers = array_unique($updatedUsers);

		$app->log('Updating last_access stats for ' . count($uniqueUsers) . ' mail users', LOGLEVEL_DEBUG);

		// Date/time rounded to hours.
		$now = time() - (time() % (60 * 60));
		$sqlStatement = "UPDATE mail_user SET last_access=? WHERE email=? AND server_id=?";

		// Save to master db.
		foreach ($uniqueUsers as $user) {
			$ret = $app->dbmaster->query($sqlStatement, $now, $user, $conf['server_id']);
		}
	}
}
