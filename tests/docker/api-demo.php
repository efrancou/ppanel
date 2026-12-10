<?php
// Creates a client with a website, a database (with its user) and a mail domain with a mailbox
// through the JSON remote API of ISPConfig 3. Runs inside the container (or anywhere with PHP curl
// and the panel URL). Usage: php api-demo.php <remote user> <password> <domain> [server_id] [url]
if($argc < 4) {
	fwrite(STDERR, "usage: php api-demo.php <remote user> <password> <domain> [server_id] [url]\n");
	exit(2);
}
$user = $argv[1];
$pass = $argv[2];
$domain = $argv[3];
$sid = isset($argv[4]) ? (int)$argv[4] : 1;
$url = isset($argv[5]) ? $argv[5] : 'https://localhost:8080/remote/json.php';
$short = substr(preg_replace('/[^a-z0-9]/', '', strtolower($domain)), 0, 10);

function call($method, $data) {
	global $url;
	$ch = curl_init($url.'?'.$method);
	curl_setopt_array($ch, array(CURLOPT_POST => true, CURLOPT_POSTFIELDS => json_encode($data),
		CURLOPT_RETURNTRANSFER => true, CURLOPT_SSL_VERIFYPEER => false, CURLOPT_SSL_VERIFYHOST => 0, CURLOPT_TIMEOUT => 120));
	$raw = curl_exec($ch);
	$answer = json_decode((string)$raw, true);
	if(!is_array($answer) || $answer['code'] !== 'ok') {
		fwrite(STDERR, "$method failed: ".($raw === false ? curl_error($ch) : $raw)."\n");
		exit(1);
	}
	return $answer['response'];
}

$s = call('login', array('username' => $user, 'password' => $pass));

$client_id = call('client_add', array('session_id' => $s, 'reseller_id' => 0, 'params' => array(
	'company_name' => 'Test company', 'contact_name' => 'Test Client', 'email' => 'client@'.$domain,
	'username' => 'c'.$short, 'password' => 'Client-Pass-123', 'language' => 'en', 'usertheme' => 'default',
	'country' => 'DE', 'customer_no' => '', 'vat_id' => '', 'street' => '', 'zip' => '', 'city' => '', 'state' => '',
	'telephone' => '', 'mobile' => '', 'fax' => '', 'internet' => '', 'icq' => '', 'notes' => '',
	'default_mailserver' => $sid, 'default_webserver' => $sid, 'default_dnsserver' => $sid, 'default_dbserver' => $sid,
	'mail_servers' => (string)$sid, 'web_servers' => (string)$sid, 'dns_servers' => (string)$sid, 'db_servers' => (string)$sid,
	'web_php_options' => 'no,php-fpm', 'ssh_chroot' => 'no,jailkit', 'limit_web_domain' => -1, 'limit_web_quota' => -1,
	'limit_web_subdomain' => -1, 'limit_web_aliasdomain' => -1, 'limit_ftp_user' => -1, 'limit_shell_user' => 0,
	'limit_maildomain' => -1, 'limit_mailbox' => -1, 'limit_mailalias' => -1, 'limit_mailforward' => -1,
	'limit_mailquota' => -1, 'limit_database' => -1, 'limit_database_quota' => -1, 'limit_cron' => 0,
	'limit_cron_type' => 'url', 'limit_cron_frequency' => 5, 'limit_traffic_quota' => -1,
	'limit_dns_zone' => -1, 'limit_dns_record' => -1, 'limit_client' => 0, 'parent_client_id' => 0,
	'template_master' => 0, 'template_additional' => '', 'created_at' => 0)));

$web_id = call('sites_web_domain_add', array('session_id' => $s, 'client_id' => $client_id, 'params' => array(
	'server_id' => $sid, 'ip_address' => '*', 'domain' => $domain, 'type' => 'vhost', 'parent_domain_id' => 0,
	'vhost_type' => 'name', 'hd_quota' => -1, 'traffic_quota' => -1, 'cgi' => 'n', 'ssi' => 'n', 'suexec' => 'y',
	'errordocs' => 1, 'is_subdomainwww' => 1, 'subdomain' => 'www', 'php' => 'php-fpm',
	'redirect_type' => '', 'redirect_path' => '', 'ssl' => 'n', 'ssl_letsencrypt' => 'n', 'stats_type' => 'awstats',
	'allow_override' => 'All', 'apache_directives' => '', 'php_open_basedir' => '', 'pm' => 'ondemand',
	'pm_max_requests' => 0, 'pm_process_idle_timeout' => 10, 'custom_php_ini' => '', 'backup_interval' => 'none',
	'backup_copies' => 1, 'active' => 'y', 'traffic_quota_lock' => 'n', 'http_port' => '80', 'https_port' => '443',
	'server_php_id' => 0, 'document_root' => '', 'system_user' => '', 'system_group' => '', 'log_retention' => 10,
	'pm_max_children' => 10, 'pm_start_servers' => 2, 'pm_min_spare_servers' => 1, 'pm_max_spare_servers' => 5)));

$db_user_id = call('sites_database_user_add', array('session_id' => $s, 'client_id' => $client_id, 'params' => array(
	'server_id' => $sid, 'database_user' => 'u'.$short, 'database_password' => 'Db-Pass-123')));
$db_id = call('sites_database_add', array('session_id' => $s, 'client_id' => $client_id, 'params' => array(
	'server_id' => $sid, 'type' => 'mysql', 'parent_domain_id' => $web_id, 'database_name' => 'd'.$short,
	'database_user_id' => $db_user_id, 'database_ro_user_id' => 0, 'database_charset' => 'utf8mb4',
	'remote_access' => 'n', 'remote_ips' => '', 'backup_interval' => 'none', 'backup_copies' => 1,
	'active' => 'y', 'database_quota' => -1)));

$mail_domain_id = call('mail_domain_add', array('session_id' => $s, 'client_id' => $client_id, 'params' => array(
	'server_id' => $sid, 'domain' => $domain, 'active' => 'y')));
$mailuser_id = call('mail_user_add', array('session_id' => $s, 'client_id' => $client_id, 'params' => array(
	'server_id' => $sid, 'email' => 'info@'.$domain, 'login' => 'info@'.$domain, 'password' => 'Mail-Pass-123',
	'name' => 'Info', 'uid' => 5000, 'gid' => 5000, 'maildir' => '/var/vmail/'.$domain.'/info', 'maildir_format' => 'maildir',
	'quota' => 0, 'cc' => '', 'homedir' => '/var/vmail', 'autoresponder' => 'n', 'autoresponder_start_date' => '',
	'autoresponder_end_date' => '', 'autoresponder_text' => '', 'autoresponder_subject' => '', 'move_junk' => 'n',
	'purge_trash_days' => 0, 'purge_junk_days' => 0, 'custom_mailfilter' => '', 'postfix' => 'y', 'access' => 'y',
	'disableimap' => 'n', 'disablepop3' => 'n', 'disabledeliver' => 'n', 'disablesmtp' => 'n',
	'backup_interval' => 'none', 'backup_copies' => 1)));

call('logout', array('session_id' => $s));
echo json_encode(array('client_id' => $client_id, 'web_domain_id' => $web_id, 'database_user_id' => $db_user_id,
	'database_id' => $db_id, 'mail_domain_id' => $mail_domain_id, 'mail_user_id' => $mailuser_id)), "\n";
