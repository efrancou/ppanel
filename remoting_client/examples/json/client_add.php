<?php

require 'json_config.php';

$session_id = remote_call('login', array('username' => $username, 'password' => $password));
echo "Logged in. Session ID: $session_id\n";

//* Set the function parameters.
$reseller_id = 0;
$params = array(
	'company_name' => 'Example Ltd.',
	'gender' => '', // '', 'm' or 'f'
	'contact_firstname' => 'John',
	'contact_name' => 'Doe',
	'customer_no' => 'example-1001',
	'username' => 'exampleclient', // letters, digits, '.', '-' and '_', at most 64 characters
	'password' => 'Example-Pass-123',
	'language' => 'en', // a language of the panel, e.g. 'en' or 'de'
	'usertheme' => 'default',
	'street' => 'Example Street 1',
	'zip' => '12345',
	'city' => 'Berlin',
	'state' => '',
	'country' => 'DE', // a code of the country list or ''
	'telephone' => '+49 30 1234567',
	'mobile' => '',
	'fax' => '',
	'email' => 'info@example.com',
	'internet' => 'https://www.example.com',
	'notes' => '',
	'template_master' => 0, // 0: the limits below, or the ID of a master template
	'default_mailserver' => 1,
	'limit_maildomain' => -1, // -1: unlimited
	'limit_mailbox' => -1,
	'limit_mailalias' => -1,
	'limit_mailaliasdomain' => -1,
	'limit_mailmailinglist' => -1,
	'limit_mailforward' => -1,
	'limit_mailcatchall' => -1,
	'limit_mailrouting' => 0,
	'limit_mail_wblist' => 0,
	'limit_mailfilter' => -1,
	'limit_fetchmail' => -1,
	'limit_mailquota' => -1, // MB
	'limit_spamfilter_wblist' => 0,
	'limit_spamfilter_user' => 0,
	'limit_spamfilter_policy' => 0,
	'default_webserver' => 1,
	'limit_web_domain' => -1,
	'limit_web_quota' => -1, // MB
	'web_php_options' => 'no,php-fpm', // comma list of 'no', 'fast-cgi', 'cgi', 'mod', 'suphp' and 'php-fpm', as allowed in the system settings
	'limit_cgi' => 'n',
	'limit_ssi' => 'n',
	'limit_perl' => 'n',
	'limit_python' => 'n',
	'force_suexec' => 'y',
	'limit_hterror' => 'n',
	'limit_wildcard' => 'n',
	'limit_ssl' => 'y',
	'limit_ssl_letsencrypt' => 'y',
	'limit_web_subdomain' => -1,
	'limit_web_aliasdomain' => -1,
	'limit_ftp_user' => -1,
	'limit_shell_user' => 0,
	'ssh_chroot' => 'no,jailkit', // comma list of 'no' and 'jailkit'
	'limit_webdav_user' => 0,
	'limit_backup' => 'y',
	'default_dnsserver' => 1,
	'limit_dns_zone' => -1,
	'limit_dns_slave_zone' => -1,
	'limit_dns_record' => -1,
	'default_dbserver' => 1,
	'limit_database' => -1,
	'limit_database_user' => -1,
	'limit_database_quota' => -1, // MB
	'limit_cron' => 0,
	'limit_cron_type' => 'url', // 'url', 'chrooted' or 'full'
	'limit_cron_frequency' => 5, // minutes
	'limit_traffic_quota' => -1, // MB
	'limit_client' => 0 // 0: a client, -1 or a number: a reseller with this limit of clients
);

$client_id = remote_call('client_add', array('session_id' => $session_id, 'reseller_id' => $reseller_id, 'params' => $params));
echo "Client ID: $client_id\n";

remote_call('logout', array('session_id' => $session_id));
echo "Logged out.\n";
