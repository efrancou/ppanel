<?php

/*
Copyright (c) 2013, Marius Cramer, pixcept KG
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

class cronjob_mailbox_stats extends cronjob {

	// job schedule
	protected $_schedule = '0 0 * * *';
	protected $mailbox_traffic = array();
	protected $mail_boxes = array();
	protected $mail_rewrites = array();
	// log files with traffic lines (Amavisd in the mail log, Rspamd task lines) and the file names of their parser state; log_mail is the mail log of the distribution or the journal
	protected $log_files = array('log_mail' => 'mail_log_parser.state', '/var/log/rspamd/rspamd.log' => 'rspamd_log_parser.state');
	protected $state_dir = __DIR__;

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

		// cronjob code here

		//######################################################################################################
		// store the mailbox statistics in the database
		//######################################################################################################

		// the job runs at midnight, the counted traffic belongs to the month of the day before
		$tstamp = date('Y-m', strtotime('yesterday'));

		$parse_mail_log = false;
		$sql = "SELECT mailuser_id,maildir FROM mail_user WHERE server_id = ?";
		$records = $app->db->queryAllRecords($sql, $conf['server_id']);
		if(count($records) > 0) $parse_mail_log = true;

		foreach($records as $rec) {
			if(@is_file($rec['maildir'].'/ispconfig_mailsize')) {
				$parse_mail_log = false;

				// rename file
				rename($rec['maildir'].'/ispconfig_mailsize', $rec['maildir'].'/ispconfig_mailsize_save');

				// Read the file
				$lines = file($rec['maildir'].'/ispconfig_mailsize_save');
				$mail_traffic = 0;
				foreach($lines as $line) {
					$mail_traffic += intval($line);
				}
				unset($lines);

				// Delete backup file
				if(@is_file($rec['maildir'].'/ispconfig_mailsize_save')) unlink($rec['maildir'].'/ispconfig_mailsize_save');

				// Save the traffic stats in the sql database
				$sql = "SELECT * FROM mail_traffic WHERE month = ? AND mailuser_id = ?";
				$tr = $app->dbmaster->queryOneRecord($sql, $tstamp, $rec['mailuser_id']);

				$mail_traffic += $tr['traffic'];
				if($tr['traffic_id'] > 0) {
					$sql = "UPDATE mail_traffic SET traffic = ? WHERE traffic_id = ?";
					$app->dbmaster->query($sql, $mail_traffic, $tr['traffic_id']);
				} else {
					$sql = "INSERT INTO mail_traffic (month,mailuser_id,traffic) VALUES (?,?,?)";
					$app->dbmaster->query($sql, $tstamp, $rec['mailuser_id'], $mail_traffic);
				}
				//echo $sql;

			}

		}

		if($parse_mail_log == true) {
			$mail_boxes = array();
			$mail_rewrites = array(); // we need to read all mail aliases and forwards because the address in amavis is not always the mailbox address

			$sql = "SELECT email FROM mail_user WHERE server_id = ?";
			$records = $app->db->queryAllRecords($sql, $conf['server_id']);
			foreach($records as $record) {
				$mail_boxes[] = $record['email'];
			}
			$sql = "SELECT source, destination FROM mail_forwarding WHERE server_id = ?";
			$records = $app->db->queryAllRecords($sql, $conf['server_id']);
			foreach($records as $record) {
				$targets = preg_split('/[\n,]+/', $record['destination']);
				foreach($targets as $target) {
					if(in_array($target, $mail_boxes)) {
						if(isset($mail_rewrites[$record['source']])) $mail_rewrites[$record['source']][] = $target;
						else $mail_rewrites[$record['source']] = array($target);
					}
				}
			}
			$this->mail_boxes = $mail_boxes;
			$this->mail_rewrites = $mail_rewrites;
			unset($mail_rewrites);
			unset($mail_boxes);

			foreach($this->log_files as $log_file => $state_file) {
				$this->parse_log_file($log_file, $this->state_dir.'/'.$state_file);
			}

			// Save the traffic stats in the sql database
			$sql = "SELECT mailuser_id,email FROM mail_user WHERE server_id = ?";
			$records = $app->db->queryAllRecords($sql, $conf['server_id']);
			$mailbox_traffic = $this->mailbox_traffic;
			foreach($records as $rec) {
				if(array_key_exists($rec['email'], $mailbox_traffic)) {
					$sql = "SELECT * FROM mail_traffic WHERE month = ? AND mailuser_id = ?";
					$tr = $app->dbmaster->queryOneRecord($sql, $tstamp, $rec['mailuser_id']);

					$mail_traffic = $tr['traffic'] + $mailbox_traffic[$rec['email']];
					if($tr['traffic_id'] > 0) {
						$sql = "UPDATE mail_traffic SET traffic = ? WHERE traffic_id = ?";
						$app->dbmaster->query($sql, $mail_traffic, $tr['traffic_id']);
					} else {
						$sql = "INSERT INTO mail_traffic (month,mailuser_id,traffic) VALUES (?,?,?)";
						$app->dbmaster->query($sql, $tstamp, $rec['mailuser_id'], $mail_traffic);
					}
					//echo $sql;
				}
			}

			unset($mailbox_traffic);
		}


		parent::onRunJob();
	}

	/* this function is optional if it contains no custom code */
	public function onAfterRun() {
		global $app;

		parent::onAfterRun();
	}
	
	/* Count the traffic of the lines of $log_file and of the rotated $log_file.1 that are newer than the line in $state_file */
	private function parse_log_file($log_file, $state_file) {
		global $app;

		$prev_line = false;
		$last_line = false;
		$last_rotated_line = false;
		$read_rotated = true;

		if(file_exists($state_file)) {
			$prev_line = $this->parse_mail_log_line(trim(file_get_contents($state_file)));
		}

		$journalmatch = '';
		if($log_file == 'log_mail') {
			$app->load('monitor_tools');
			$tools = new monitor_tools();
			list($log_file, $journalmatch) = $tools->getLogSource('log_mail');
		}
		$sources = array($log_file, $log_file.'.1');
		if($log_file == '') {
			if($journalmatch == '') return;
			// the journal from the time of the last processed line on
			$sources = array('journalctl --no-pager '.($prev_line && is_int($prev_line['timestamp']) ? '--since=@'.$prev_line['timestamp'].' ' : '').escapeshellcmd($journalmatch));
		}

		foreach($sources as $rotated => $file) {
			if($log_file == '') {
				$fp = popen($file, 'r');
			} else {
				// the rotated log is only read when the current log does not reach back to the last run
				if(!file_exists($file) || ($rotated && !$read_rotated)) continue;
				$fp = fopen($file, 'r');
			}
			if(!$fp) continue;
			while($line = fgets($fp)) {
				$cur_line = $this->parse_mail_log_line($line);
				if(!$cur_line) continue;

				if($prev_line) {
					// check if this line has to be processed
					if($cur_line['timestamp'] < $prev_line['timestamp']) {
						$read_rotated = false;
						continue; // already processed
					} elseif($cur_line['timestamp'] == $prev_line['timestamp'] && $cur_line['message-id'] == $prev_line['message-id']) {
						$read_rotated = false;
						$prev_line = false; // this line has already been processed but the next one has to be!
						continue;
					}
				}

				$this->add_mailbox_traffic($cur_line['from'], $cur_line['size']);
				foreach($cur_line['to'] as $to) {
					$this->add_mailbox_traffic($to, $cur_line['size']);
				}
				if($rotated) $last_rotated_line = $line;
				else $last_line = $line;
			}
			if($log_file == '') pclose($fp);
			else fclose($fp);
		}

		// store the newest processed line
		if(!$last_line) $last_line = $last_rotated_line;
		if($last_line) file_put_contents($state_file, $last_line);
	}

	private function parse_mail_log_line($line) {
		//Oct 31 17:35:48 mx01 amavis[32014]: (32014-05) Passed CLEAN, [IPv6:xxxxx] [IPv6:xxxxx] <xxx@yyyy> -> <aaaa@bbbb>, Message-ID: <xxxx@yyyyy>, mail_id: xxxxxx, Hits: -1.89, size: 1591, queued_as: xxxxxxx, 946 ms

		// Oct 31 17:35:48
		$timestampSyslog = '\w+\s+\d+\s+\d+:\d+:\d+';
		$timePatternRsyslog = 'Y-m-d\TH:i:sT';
		// 2019-02-12T18:17:19+01:00
		$timestampRsyslog = '\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}[\+-]\d{2}:\d{2}';
		// 2019-02-12T18:17:19.203313+01:00
		$timestampHighPrecision = '\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}\.\d+[\+-]\d{2}:\d{2}';
		$timePatternHighPrecision = 'Y-m-d\TH:i:s.uT';

		$timestampAll = $timestampSyslog . '|' . $timestampRsyslog . '|' . $timestampHighPrecision;

		// 2024-01-15 10:23:45 #1234(normal) <a1b2c3>; task; rspamd_task_write_log: id: <msgid>, qid: <ABC>, ip: 192.0.2.1, from: <x@y>, (default: F (no action): [0.10/15.00] [SYMBOLS]), len: 1591, time: 85.3ms, dns req: 12, digest: <hex>, rcpts: <a@b>,<c@d>, mime_rcpts: <a@b>
		if(preg_match('/^(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}) .*rspamd_task_write_log: id: <([^>]*)>,(?:.*? from: <([^>]*)>,)?.*\]\), len: (\d+), time: .* rcpts: ((?:<[^>]*>,?)+)/', $line, $matches)) {
			$timestamp = strtotime($matches[1]);
			if(!$timestamp) return false;
			preg_match_all('/<([^>]+)>/', $matches[5], $recipients);
			$to = array();
			foreach($recipients[1] as $recipient) {
				if($recipient != $matches[3]) $to[] = $recipient;
			}
			return array('line' => $line, 'timestamp' => $timestamp, 'size' => $matches[4], 'from' => $matches[3], 'to' => $to, 'message-id' => $matches[2]);
		}

		if(preg_match('/^('. $timestampAll .')\s+[^ ]+\s+amavis.* <([^>]+)>\s+->\s+((<[^>]+>,)+) .*Message-ID:\s+<([^>]+)>.* size:\s+(\d+),.*$/', $line, $matches) == false) return false;

		$timestamp = strtotime($matches[1]);
		if(!$timestamp) {
			$timestamp = DateTime::createFromFormat($timePatternRsyslog, $matches[1]);
		}
		if(!$timestamp) {
			$timestamp = DateTime::createFromFormat($timePatternHighPrecision, $matches[1]);
		}
		if(!$timestamp) return false;

		$to = array();
		$recipients = explode(',', $matches[3]);
		foreach($recipients as $recipient) {
			$recipient = substr($recipient, 1, -1);
			if(!$recipient || $recipient == $matches[2]) continue;
			$to[] = $recipient;
		}
		return array('line' => $line, 'timestamp' => $timestamp, 'size' => $matches[6], 'from' => $matches[2], 'to' => $to, 'message-id' => $matches[5]);
	}
	
	private function add_mailbox_traffic($address, $traffic) {

		$address = strtolower($address);

		if(in_array($address, $this->mail_boxes) == true) {
			if(!isset($this->mailbox_traffic[$address])) $this->mailbox_traffic[$address] = 0;
			$this->mailbox_traffic[$address] += $traffic;
		} elseif(array_key_exists($address, $this->mail_rewrites)) {
			foreach($this->mail_rewrites[$address] as $address) {
				if(!isset($this->mailbox_traffic[$address])) $this->mailbox_traffic[$address] = 0;
				$this->mailbox_traffic[$address] += $traffic;
			}
		} else {
			// this is not a local address - skip it
		}
	}

}

?>
