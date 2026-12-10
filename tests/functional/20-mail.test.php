<?php
/* Mail: domains, mailboxes, aliases and filters through the remote API and the panel, applied by server.sh to Postfix, Dovecot and Rspamd */

/* A mail domain of the client (default: a new client) through the API. Returns array(client, domain, domain id) */
function mail_domain(TestContext $t, $client = null) {
	if($client === null) $client = $t->createClient();
	$domain = $t->uid('m').substr(bin2hex(random_bytes(2)), 0, 3).'.test';
	$domain_id = (int)$t->api()->call('mail_domain_add', array('client_id' => $client['client_id'], 'params' => array(
		'server_id' => (int)$client['default_mailserver'], 'domain' => $domain, 'active' => 'y',
	)));
	return array($client, $domain, $domain_id);
}

/* A mailbox of the client through the API, returns its mailuser_id */
function mail_mailbox(TestContext $t, $client, $email, $password, $params = array()) {
	list($local, $domain) = explode('@', $email);
	$params = array_merge(array(
		'server_id' => (int)$client['default_mailserver'], 'email' => $email, 'login' => $email, 'password' => $password,
		'name' => $local, 'uid' => 5000, 'gid' => 5000, 'maildir' => "/var/vmail/$domain/$local", 'homedir' => '/var/vmail',
		'quota' => 0, 'cc' => '', 'postfix' => 'y', 'access' => 'y', 'disableimap' => 'n', 'disablepop3' => 'n',
		'disabledeliver' => 'n', 'disablesmtp' => 'n', 'autoresponder' => 'n', 'move_junk' => 'n', 'custom_mailfilter' => '',
		'purge_trash_days' => 0, 'purge_junk_days' => 0,
	), $params);
	return (int)$t->api()->call('mail_user_add', array('client_id' => $client['client_id'], 'params' => $params));
}

/* Exit code of a Dovecot password check, 0 = authenticated */
function mail_auth(TestContext $t, $email, $password) {
	list($code) = $t->sh('doveadm auth test '.escapeshellarg($email).' '.escapeshellarg($password));
	return $code;
}

/* Lookup in a Postfix map of ISPConfig ("mailboxes", "forwardings", ...), '' when not found */
function mail_postmap(TestContext $t, $key, $map) {
	list(, $out) = $t->sh('postmap -q '.escapeshellarg($key).' mysql:/etc/postfix/mysql-virtual_'.$map.'.cf');
	return trim($out);
}

/* Sends a mail through the local Postfix, returns the unique subject */
function mail_send(TestContext $t, $to) {
	$subject = 'Test '.$t->uid().' '.bin2hex(random_bytes(4));
	$t->shOk('printf '.escapeshellarg("From: sender@example.com\nTo: $to\nSubject: $subject\n\nTest mail.\n").' | /usr/sbin/sendmail -f sender@example.com '.escapeshellarg($to));
	return $subject;
}

/* Waits until a mail with the subject is in the INBOX of the mailbox */
function mail_wait(TestContext $t, $email, $subject, $timeout = 30) {
	$end = microtime(true) + $timeout;
	do {
		list($code, $out) = $t->sh('doveadm search -u '.escapeshellarg($email).' mailbox INBOX header subject '.escapeshellarg($subject));
		if($code === 0 && trim($out) !== '') return;
		usleep(500000);
	} while(microtime(true) < $end);
	list(, $log) = $t->sh('tail -n 15 /var/log/mail.log');
	$t->fail("mail \"$subject\" not delivered to $email within {$timeout}s\n$log");
}

test('mailbox through the API is known to Postfix and Dovecot, also with a non-ASCII password', function (TestContext $t) {
	list($client, $domain) = mail_domain($t);
	$email = 'info@'.$domain;
	$password = 'Pässwörd-1'.$t->uid();
	mail_mailbox($t, $client, $email, $password);
	$t->processDatalog();

	$t->assertEquals($domain, mail_postmap($t, $domain, 'domains'), 'Postfix: mail domain');
	$t->assertEquals("$domain/info/", mail_postmap($t, $email, 'mailboxes'), 'Postfix: mailbox');
	$t->assertEquals(0, mail_auth($t, $email, $password), 'Dovecot authenticates the non-ASCII password');
});

test('mail sent locally is delivered to the mailbox', function (TestContext $t) {
	list($client, $domain) = mail_domain($t);
	$email = 'user@'.$domain;
	mail_mailbox($t, $client, $email, 'Mail-'.bin2hex(random_bytes(6)));
	$t->processDatalog();
	mail_wait($t, $email, mail_send($t, $email));
	$t->shOk('ls /var/vmail/'.escapeshellarg($domain).'/user/Maildir/new/ | grep -q .');
});

test('mailbox password change through the API is used by Dovecot', function (TestContext $t) {
	list($client, $domain) = mail_domain($t);
	$email = 'change@'.$domain;
	$old = 'Old-'.bin2hex(random_bytes(6));
	$new = 'Nëw-'.bin2hex(random_bytes(6));
	$id = mail_mailbox($t, $client, $email, $old);
	$t->processDatalog();
	$t->assertEquals(0, mail_auth($t, $email, $old), 'old password before the change');

	$t->api()->call('mail_user_update', array('client_id' => $client['client_id'], 'primary_id' => $id, 'params' => array('email' => $email, 'password' => $new)));
	$t->processDatalog();
	$t->assertEquals(0, mail_auth($t, $email, $new), 'new password');
	$t->assertTrue(mail_auth($t, $email, $old) !== 0, 'old password refused');
});

/* Creates a mailbox with the panel form, returns the mail_user record */
function mail_panel_mailbox(TestContext $t, PanelClient $panel, $domain_id, $local, $password) {
	$r = $panel->submitForm('mail/mail_user_edit.php', 0, array(
		'email_local_part' => $local, 'email_domain' => $domain_id, 'name' => $local, 'password' => $password,
		'repeat_password' => $password, 'quota' => 0,
	));
	$t->assertEquals(302, $r->status, 'mailbox saved: '.$r->formErrors());
	$domain = $t->sqlValue('SELECT domain FROM mail_domain WHERE domain_id = ?', $domain_id);
	return $t->sqlRow('SELECT * FROM mail_user WHERE email = ?', $local.'@'.$domain);
}

test('admin creates and changes a mailbox in the panel', function (TestContext $t) {
	list($client, $domain, $domain_id) = mail_domain($t);
	$panel = $t->panel();
	$password = 'Panel-'.bin2hex(random_bytes(6));
	$user = mail_panel_mailbox($t, $panel, $domain_id, 'admin', $password);
	$t->assertTrue(is_array($user), 'mail_user record');
	$t->assertEquals($client['sys_groupid'], $user['sys_groupid'], 'mailbox belongs to the client of the domain');
	$t->processDatalog();
	$t->assertEquals("$domain/admin/", mail_postmap($t, $user['email'], 'mailboxes'), 'Postfix: mailbox');
	$t->assertEquals(0, mail_auth($t, $user['email'], $password), 'Dovecot: password');

	$new = 'Pänel-'.bin2hex(random_bytes(6));
	$r = $panel->submitForm('mail/mail_user_edit.php', $user['mailuser_id'], array('password' => $new, 'repeat_password' => $new, 'name' => 'Changed'));
	$t->assertEquals(302, $r->status, 'mailbox change saved: '.$r->formErrors());
	$t->assertEquals('Changed', $t->sqlValue('SELECT name FROM mail_user WHERE mailuser_id = ?', $user['mailuser_id']), 'name changed');
	$t->processDatalog();
	$t->assertEquals(0, mail_auth($t, $user['email'], $new), 'Dovecot: changed password');
});

test('client creates a mailbox in the panel', function (TestContext $t) {
	list($client, $domain, $domain_id) = mail_domain($t);
	$panel = $t->panel($client['username'], $client['password']);
	$password = 'Client-'.bin2hex(random_bytes(6));
	$user = mail_panel_mailbox($t, $panel, $domain_id, 'office', $password);
	$t->assertTrue(is_array($user), 'mail_user record');
	$t->assertEquals($client['sys_groupid'], $user['sys_groupid'], 'mailbox belongs to the client');
	$t->processDatalog();
	$t->assertEquals("$domain/office/", mail_postmap($t, $user['email'], 'mailboxes'), 'Postfix: mailbox');
	$t->assertEquals(0, mail_auth($t, $user['email'], $password), 'Dovecot: password');
	mail_wait($t, $user['email'], mail_send($t, $user['email']));
});

test('alias, forward and catchall are resolved by Postfix', function (TestContext $t) {
	list($client, $domain) = mail_domain($t);
	$email = 'box@'.$domain;
	mail_mailbox($t, $client, $email, 'Mail-'.bin2hex(random_bytes(6)));
	$api = $t->api();
	$server_id = (int)$client['default_mailserver'];
	foreach(array(
		'mail_alias_add' => array('source' => 'alias@'.$domain, 'destination' => $email, 'type' => 'alias'),
		'mail_forward_add' => array('source' => 'fwd@'.$domain, 'destination' => 'someone@example.com', 'type' => 'forward'),
		'mail_catchall_add' => array('source' => '@'.$domain, 'destination' => $email, 'type' => 'catchall'),
	) as $function => $params) {
		$api->call($function, array('client_id' => $client['client_id'], 'params' => array_merge(array('server_id' => $server_id, 'active' => 'y'), $params)));
	}
	$t->processDatalog();

	$t->assertEquals($email, mail_postmap($t, 'alias@'.$domain, 'forwardings'), 'alias');
	$t->assertEquals('someone@example.com', mail_postmap($t, 'fwd@'.$domain, 'forwardings'), 'forward');
	$t->assertEquals($email, mail_postmap($t, 'unknown@'.$domain, 'forwardings'), 'catchall for an unknown address');
	$t->assertEquals('', mail_postmap($t, $email, 'forwardings'), 'no catchall for the mailbox itself');
	mail_wait($t, $email, mail_send($t, 'alias@'.$domain));
	mail_wait($t, $email, mail_send($t, 'unknown@'.$domain));
});

test('mail to an alias domain is delivered to the mailbox of the target domain', function (TestContext $t) {
	list($client, $domain) = mail_domain($t);
	list(, $alias_domain) = mail_domain($t, $client);
	$email = 'box@'.$domain;
	mail_mailbox($t, $client, $email, 'Mail-'.bin2hex(random_bytes(6)));
	$t->api()->call('mail_aliasdomain_add', array('client_id' => $client['client_id'], 'params' => array(
		'server_id' => (int)$client['default_mailserver'], 'source' => '@'.$alias_domain, 'destination' => '@'.$domain, 'type' => 'aliasdomain', 'active' => 'y',
	)));
	$t->processDatalog();

	$t->assertEquals($domain, mail_postmap($t, $alias_domain, 'alias_domains'), 'Postfix: alias domain');
	mail_wait($t, $email, mail_send($t, 'box@'.$alias_domain));
});

test('spamfilter white- and blacklist entries of a mailbox are written for Rspamd', function (TestContext $t) {
	list($client, $domain, $domain_id) = mail_domain($t, $t->createClient(array('limit_spamfilter_wblist' => -1)));
	// the panel form creates the spamfilter_users record of the mailbox
	$panel = $t->panel($client['username'], $client['password']);
	$user = mail_panel_mailbox($t, $panel, $domain_id, 'spam', 'Spam-'.bin2hex(random_bytes(6)));
	$rid = $t->sqlValue('SELECT id FROM spamfilter_users WHERE email = ?', $user['email']);
	$t->assertTrue($rid !== null, 'spamfilter_users record of the mailbox');

	$r = $panel->submitForm('mail/spamfilter_whitelist_edit.php', 0, array(
		'server_id' => $user['server_id'], 'wb' => 'W', 'rid' => $rid, 'email' => 'friend@example.com', 'priority' => 5, 'active' => 'y',
	));
	$t->assertEquals(302, $r->status, 'whitelist entry saved: '.$r->formErrors());
	$white_id = $t->sqlValue("SELECT wblist_id FROM spamfilter_wblist WHERE rid = ? AND wb = 'W' AND email = 'friend@example.com'", $rid);
	$t->assertTrue($white_id !== null, 'whitelist record');
	$black_id = (int)$t->api()->call('mail_spamfilter_blacklist_add', array('client_id' => $client['client_id'], 'params' => array(
		'server_id' => (int)$user['server_id'], 'wb' => 'B', 'rid' => $rid, 'email' => 'spammer@example.com', 'priority' => 5, 'active' => 'y',
	)));
	$t->processDatalog();

	$white = '/etc/rspamd/local.d/users/spamfilter_wblist_'.$white_id.'.conf';
	$black = '/etc/rspamd/local.d/users/spamfilter_wblist_'.$black_id.'.conf';
	$t->assertTrue(is_file($white), "Rspamd whitelist file $white");
	$t->assertContains('friend@example.com', file_get_contents($white), 'whitelist sender');
	$t->assertContains($user['email'], file_get_contents($white), 'whitelist recipient');
	$t->assertTrue(is_file($black), "Rspamd blacklist file $black");
	$t->assertContains('spammer@example.com', file_get_contents($black), 'blacklist sender');

	$t->api()->call('mail_spamfilter_blacklist_delete', array('primary_id' => $black_id));
	$t->processDatalog();
	$t->assertFalse(is_file($black), 'blacklist file removed');
});

test('mail filter and autoresponder are written to the Sieve scripts of the mailbox', function (TestContext $t) {
	list($client, $domain) = mail_domain($t);
	$email = 'filter@'.$domain;
	$id = mail_mailbox($t, $client, $email, 'Mail-'.bin2hex(random_bytes(6)));
	$t->processDatalog();
	$maildir = "/var/vmail/$domain/filter";

	$t->api()->call('mail_user_filter_add', array('client_id' => $client['client_id'], 'params' => array(
		'mailuser_id' => $id, 'rulename' => 'newsletter', 'source' => 'Subject', 'op' => 'contains', 'searchterm' => 'Newsletter '.$t->uid(),
		'action' => 'move', 'target' => 'Junk', 'active' => 'y',
	)));
	$t->processDatalog();
	$before = $maildir.'/.ispconfig-before.sieve';
	$t->assertTrue(is_file($before), "Sieve file $before");
	$t->assertContains('if header :contains "subject" "Newsletter '.$t->uid().'"', file_get_contents($before), 'filter rule in the Sieve script');
	$t->assertContains('fileinto', file_get_contents($before), 'filter action in the Sieve script');
	// sievec replaces its output file, never pass /dev/null
	$svbin = tempnam(sys_get_temp_dir(), 'ispc-test-sieve');
	$t->cleanup(function () use ($svbin) {
		@unlink($svbin);
	});
	$t->shOk('sievec '.escapeshellarg($before).' '.escapeshellarg($svbin));

	$t->api()->call('mail_user_update', array('client_id' => $client['client_id'], 'primary_id' => $id, 'params' => array(
		'email' => $email, 'autoresponder' => 'y', 'autoresponder_subject' => 'Away '.$t->uid(), 'autoresponder_text' => 'I am on holiday.',
		'autoresponder_start_date' => date('Y-m-d H:i:s', time() - 3600), 'autoresponder_end_date' => date('Y-m-d H:i:s', time() + 86400),
	)));
	$t->processDatalog();
	$after = file_get_contents($maildir.'/.ispconfig.sieve');
	$t->assertTrue((bool)preg_match('/vacation\s+:days/', $after), 'vacation action in the Sieve script');
	$t->assertContains('Away '.$t->uid(), $after, 'autoresponder subject');
	$t->assertContains('I am on holiday.', $after, 'autoresponder text');
	$t->shOk('sievec '.escapeshellarg($maildir.'/.ispconfig.sieve').' '.escapeshellarg($svbin));
});

test('mail user logs in to the panel and changes the own password', function (TestContext $t) {
	list($client, $domain) = mail_domain($t);
	$email = 'login@'.$domain;
	$password = 'Login-'.bin2hex(random_bytes(6));
	mail_mailbox($t, $client, $email, $password);
	$t->processDatalog();

	$panel = $t->panel($email, $password);
	$r = $panel->get('mailuser/mail_user_password_edit.php');
	$t->assertEquals(200, $r->status, 'password page of the mail user module');
	$t->assertContains($email, $r->body, 'page shows the mailbox');

	$new = 'Nëw-Login-'.bin2hex(random_bytes(6));
	$r = $panel->submitForm('mailuser/mail_user_password_edit.php', 0, array('current_password' => $password, 'password' => $new, 'repeat_password' => $new));
	$t->assertTrue(in_array($r->status, array(200, 302)) && $r->formErrors() === '', 'password saved: '.$r->formErrors());
	$t->processDatalog();
	$t->assertEquals(0, mail_auth($t, $email, $new), 'Dovecot: new password');
	$t->assertTrue(mail_auth($t, $email, $password) !== 0, 'Dovecot: old password refused');
	$t->panel($email, $new);
});
