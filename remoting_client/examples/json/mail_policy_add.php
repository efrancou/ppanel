<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$client_id = 1;
$params = array(
	'policy_name' => 'Example policy',
	'virus_lover' => 'N', // the Y/N fields: 'Y' or 'N'
	'spam_lover' => 'N',
	'banned_files_lover' => 'N',
	'bad_header_lover' => 'N',
	'bypass_virus_checks' => 'N',
	'bypass_banned_checks' => 'N',
	'bypass_header_checks' => 'N',
	'virus_quarantine_to' => '', // the *_quarantine_to fields: empty, a name or an address
	'spam_quarantine_to' => '',
	'banned_quarantine_to' => '',
	'bad_header_quarantine_to' => '',
	'clean_quarantine_to' => '',
	'other_quarantine_to' => '',
	'spam_tag_level' => 3,
	'spam_tag2_level' => 6.9,
	'spam_kill_level' => 10,
	'spam_dsn_cutoff_level' => 0,
	'spam_quarantine_cutoff_level' => 0,
	'spam_modifies_subj' => 'Y',
	'spam_subject_tag' => '',
	'spam_subject_tag2' => '***SPAM***',
	'addr_extension_virus' => '', // the addr_extension_* fields: empty or a name
	'addr_extension_spam' => '',
	'addr_extension_banned' => '',
	'addr_extension_bad_header' => '',
	'warnvirusrecip' => 'N',
	'warnbannedrecip' => 'N',
	'warnbadhrecip' => 'N',
	'newvirus_admin' => '', // the *_admin fields: empty or an address
	'virus_admin' => '',
	'banned_admin' => '',
	'bad_header_admin' => '',
	'spam_admin' => '',
	'message_size_limit' => 0, // bytes, 0: no limit
	'banned_rulenames' => '', // empty or names separated by commas
	'rspamd_greylisting' => 'n', // 'y' or 'n'
	'rspamd_spam_greylisting_level' => 4,
	'rspamd_spam_tag_level' => 6,
	'rspamd_spam_tag_method' => 'rewrite_subject', // 'add_header' or 'rewrite_subject'
	'rspamd_spam_kill_level' => 10
);

$policy_id = remote_call('mail_policy_add', array('session_id' => $session_id, 'client_id' => $client_id, 'params' => $params));
echo "Policy ID: $policy_id\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
