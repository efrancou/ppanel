# ISPConfig remote API

The remote API lets other programs manage ISPConfig: clients, websites, email, DNS, databases and the server
settings. Every function of the API has a page with its parameters, its return value and a SOAP and a JSON example.

## Access

- Create a remote user under System > Remote Users and enable the functions it may use. "Remote Access" with a
  list of addresses limits where it may log in from.
- The API is part of the ISPConfig panel, by default on port 8080:
  - SOAP: `https://<server>:8080/remote/index.php`
  - JSON: `https://<server>:8080/remote/json.php?<function>` with the parameters as a JSON object in the body of a
    POST request, named like on the function pages. The answer is a JSON object with `code` (`ok` or an error
    code), `message` (the error message) and `response` (the result).
- Every session starts with [login](login.md), which returns the session ID for the other calls, and ends with
  [logout](logout.md).
- Errors are SOAP faults, or a JSON answer with an error `code`. Values that the panel form refuses are refused
  with `data_processing_error` and the message of the field.
- Remote users act with the rights of the administrator for the functions they may use. The `client_id`
  parameter of the add functions sets the client that owns the new record.
- The update functions take only the fields to change; the other fields keep their stored values.

## Examples

The folder [`remoting_client/examples`](../examples) has a runnable example for every function: `<function>.php`
uses SOAP, `json/<function>.php` uses JSON. Set the URL and the login of your remote user in `soap_config.php`
and `json/json_config.php` (`$verify_ssl = false` accepts a self-signed certificate of the panel) and run an
example with `php <function>.php`. The add examples create records named `example.com`; the IDs in the examples
(e.g. client 1, website 1) have to be changed to records of your server.

The changes of the API in each ISPConfig version are listed in
[`docs/Remote_API_changes.md`](../../docs/Remote_API_changes.md).

These pages are generated from the examples with `php build.php` in this folder; change the examples, not the
pages.

## Login and session

- [get_function_list](get_function_list.md): Lists the functions of the remote API.
- [login](login.md): Logs a remote user (System > Remote Users) in and starts a session for the other functions of the remote API.
- [logout](logout.md): Ends a session of the remote API.

## Clients

- [client_add](client_add.md): Adds a client together with its panel login. With limit_client other than 0 the record is added as reseller.
- [client_change_password](client_change_password.md): Sets a new password for the panel login of a client.
- [client_delete](client_delete.md): Deletes a client record together with its panel login and its group.
- [client_delete_everything](client_delete_everything.md): Deletes a client together with all its records: websites, databases, FTP, shell and WebDAV users, cron jobs,
- [client_get](client_get.md): Reads a client record.
- [client_get_all](client_get_all.md): Lists the IDs of all clients and resellers.
- [client_get_by_customer_no](client_get_by_customer_no.md): Reads the client with a customer number.
- [client_get_by_groupid](client_get_by_groupid.md): Reads the client of a group (the sys_groupid of the records of a client).
- [client_get_by_username](client_get_by_username.md): Reads the panel user (sys_user) with a user name, e.g. the login of a client.
- [client_get_emailcontact](client_get_emailcontact.md): Reads the contact data of a client for sending an email.
- [client_get_groupid](client_get_groupid.md): Reads the ID of the group of a client. The records of the client (websites, mail domains, ...) have this ID
- [client_get_id](client_get_id.md): Reads the client ID of a panel user.
- [client_get_sites_by_user](client_get_sites_by_user.md): Lists the websites (vhost) that a panel user or group may read.
- [client_login_get](client_login_get.md): Checks the login data of a panel user, e.g. for the login form of another application. A user name with @ is
- [client_template_additional_add](client_template_additional_add.md): Assigns an additional client template to a client. The limits of the client are recalculated from its
- [client_template_additional_delete](client_template_additional_delete.md): Removes an assigned additional client template from a client. The limits of the client are recalculated from
- [client_template_additional_get](client_template_additional_get.md): Lists the additional client templates assigned to a client.
- [client_templates_get_all](client_templates_get_all.md): Lists all client templates (master and additional templates).
- [client_update](client_update.md): Changes a client or reseller.

## Domains

- [domains_domain_add](domains_domain_add.md): Adds a domain to the domain module (Clients > Domains). With the domain module on (System > Interface > Main
- [domains_domain_delete](domains_domain_delete.md): Deletes a domain of the domain module.
- [domains_domain_get](domains_domain_get.md): Reads a domain of the domain module.
- [domains_domain_update](domains_domain_update.md): Changes a domain of the domain module.
- [domains_get_all_by_user](domains_get_all_by_user.md): Lists the domains of the domain module that belong to a group.

## Websites

- [ftptrafficquota_data](ftptrafficquota_data.md): Returns the FTP traffic of the active websites, subdomains and alias domains of a client.
- [quota_get_by_user](quota_get_by_user.md): Returns the websites of a client with their disk usage and quota.
- [sites_web_aliasdomain_add](sites_web_aliasdomain_add.md): Adds an alias domain to a website: the website answers also for this domain (or redirects it).
- [sites_web_aliasdomain_delete](sites_web_aliasdomain_delete.md): Deletes an alias domain of a website.
- [sites_web_aliasdomain_get](sites_web_aliasdomain_get.md): Returns an alias domain of a website.
- [sites_web_aliasdomain_update](sites_web_aliasdomain_update.md): Changes an alias domain of a website.
- [sites_web_domain_add](sites_web_domain_add.md): Adds a website.
- [sites_web_domain_backup](sites_web_domain_backup.md): Asks the server to download, restore or delete a backup of a website.
- [sites_web_domain_backup_list](sites_web_domain_backup_list.md): Lists the backups of a website (files and databases) that the servers have made.
- [sites_web_domain_delete](sites_web_domain_delete.md): Deletes a website.
- [sites_web_domain_get](sites_web_domain_get.md): Returns a website.
- [sites_web_domain_set_status](sites_web_domain_set_status.md): Enables or disables a website.
- [sites_web_domain_update](sites_web_domain_update.md): Changes a website.
- [sites_web_folder_add](sites_web_folder_add.md): Adds a protected folder (HTTP basic authentication) to a website.
- [sites_web_folder_delete](sites_web_folder_delete.md): Deletes a protected folder of a website and its users.
- [sites_web_folder_get](sites_web_folder_get.md): Returns a protected folder of a website.
- [sites_web_folder_update](sites_web_folder_update.md): Changes a protected folder of a website.
- [sites_web_folder_user_add](sites_web_folder_user_add.md): Adds a user to a protected folder.
- [sites_web_folder_user_delete](sites_web_folder_user_delete.md): Deletes a user of a protected folder.
- [sites_web_folder_user_get](sites_web_folder_user_get.md): Returns a user of a protected folder.
- [sites_web_folder_user_update](sites_web_folder_user_update.md): Changes a user of a protected folder.
- [sites_web_subdomain_add](sites_web_subdomain_add.md): Adds a subdomain to a website: the website answers also for this subdomain (or redirects it).
- [sites_web_subdomain_delete](sites_web_subdomain_delete.md): Deletes a subdomain of a website.
- [sites_web_subdomain_get](sites_web_subdomain_get.md): Returns a subdomain of a website.
- [sites_web_subdomain_update](sites_web_subdomain_update.md): Changes a subdomain of a website.
- [sites_web_vhost_aliasdomain_add](sites_web_vhost_aliasdomain_add.md): Adds an alias domain with its own folder in a website (own vhost, runs as the user of the website).
- [sites_web_vhost_aliasdomain_delete](sites_web_vhost_aliasdomain_delete.md): Deletes an alias domain with its own folder in a website.
- [sites_web_vhost_aliasdomain_get](sites_web_vhost_aliasdomain_get.md): Returns an alias domain with its own folder in a website.
- [sites_web_vhost_aliasdomain_update](sites_web_vhost_aliasdomain_update.md): Changes an alias domain with its own folder in a website.
- [sites_web_vhost_subdomain_add](sites_web_vhost_subdomain_add.md): Adds a subdomain with its own folder in a website (own vhost, runs as the user of the website).
- [sites_web_vhost_subdomain_delete](sites_web_vhost_subdomain_delete.md): Deletes a subdomain with its own folder in a website.
- [sites_web_vhost_subdomain_get](sites_web_vhost_subdomain_get.md): Returns a subdomain with its own folder in a website.
- [sites_web_vhost_subdomain_update](sites_web_vhost_subdomain_update.md): Changes a subdomain with its own folder in a website.
- [sites_webdav_user_add](sites_webdav_user_add.md): Adds a WebDAV user to a website (Apache servers only).
- [sites_webdav_user_delete](sites_webdav_user_delete.md): Deletes a WebDAV user of a website.
- [sites_webdav_user_get](sites_webdav_user_get.md): Returns a WebDAV user of a website.
- [sites_webdav_user_update](sites_webdav_user_update.md): Changes a WebDAV user of a website.
- [trafficquota_get_by_user](trafficquota_get_by_user.md): Returns the web traffic of the active websites, subdomains and alias domains of a client.

## FTP, shell and cron

- [sites_cron_add](sites_cron_add.md): Adds a cron job to a website.
- [sites_cron_delete](sites_cron_delete.md): Deletes a cron job.
- [sites_cron_get](sites_cron_get.md): Returns a cron job.
- [sites_cron_update](sites_cron_update.md): Changes a cron job.
- [sites_ftp_user_add](sites_ftp_user_add.md): Adds an FTP user to a website.
- [sites_ftp_user_delete](sites_ftp_user_delete.md): Deletes an FTP user.
- [sites_ftp_user_get](sites_ftp_user_get.md): Returns an FTP user.
- [sites_ftp_user_server_get](sites_ftp_user_server_get.md): Returns the configuration of the server an FTP user is on.
- [sites_ftp_user_update](sites_ftp_user_update.md): Changes an FTP user, for example its password.
- [sites_shell_user_add](sites_shell_user_add.md): Adds a shell (SSH) user to a website.
- [sites_shell_user_delete](sites_shell_user_delete.md): Deletes a shell user.
- [sites_shell_user_get](sites_shell_user_get.md): Returns a shell user.
- [sites_shell_user_update](sites_shell_user_update.md): Changes a shell user, for example its SSH keys.

## Databases

- [databasequota_get_by_user](databasequota_get_by_user.md): Returns the databases of a client with their quota and the size they use.
- [sites_database_add](sites_database_add.md): Adds a database to a website.
- [sites_database_delete](sites_database_delete.md): Deletes a database.
- [sites_database_get](sites_database_get.md): Returns a database.
- [sites_database_get_all_by_user](sites_database_get_all_by_user.md): Returns all databases of a client with their users.
- [sites_database_update](sites_database_update.md): Changes a database.
- [sites_database_user_add](sites_database_user_add.md): Adds a database user.
- [sites_database_user_delete](sites_database_user_delete.md): Deletes a database user.
- [sites_database_user_get](sites_database_user_get.md): Returns a database user.
- [sites_database_user_update](sites_database_user_update.md): Changes a database user, for example its password.

## APS installer

- [sites_aps_available_packages_list](sites_aps_available_packages_list.md): Returns the APS packages that can be installed.
- [sites_aps_change_package_status](sites_aps_change_package_status.md): Enables or locks an APS package.
- [sites_aps_get_package_details](sites_aps_get_package_details.md): Returns the details of an APS package from its metadata.
- [sites_aps_get_package_file](sites_aps_get_package_file.md): Returns the icon or a screenshot of an APS package.
- [sites_aps_get_package_settings](sites_aps_get_package_settings.md): Returns the settings an installation of an APS package asks for.
- [sites_aps_install_package](sites_aps_install_package.md): Installs an APS package into a website.
- [sites_aps_instance_delete](sites_aps_instance_delete.md): Removes an installed APS package (APS instance) from its website.
- [sites_aps_instance_get](sites_aps_instance_get.md): Returns an installed APS package (APS instance).
- [sites_aps_instance_settings_get](sites_aps_instance_settings_get.md): Returns the settings an APS instance was installed with.
- [sites_aps_update_package_list](sites_aps_update_package_list.md): Downloads the current package list of the APS catalog and updates the packages in the panel.

## Email

- [mail_alias_add](mail_alias_add.md): Adds an email alias: the mail to the source address is delivered to a mailbox.
- [mail_alias_delete](mail_alias_delete.md): Deletes an email alias.
- [mail_alias_get](mail_alias_get.md): Returns an email alias.
- [mail_alias_update](mail_alias_update.md): Changes an email alias.
- [mail_aliasdomain_add](mail_aliasdomain_add.md): Adds an alias domain: the mail to the addresses of the source domain is delivered to the same addresses of the
- [mail_aliasdomain_delete](mail_aliasdomain_delete.md): Deletes an alias domain.
- [mail_aliasdomain_get](mail_aliasdomain_get.md): Returns an alias domain.
- [mail_aliasdomain_update](mail_aliasdomain_update.md): Changes an alias domain.
- [mail_blacklist_add](mail_blacklist_add.md): Adds an entry to the Postfix blacklist (the access table of the mail server).
- [mail_blacklist_delete](mail_blacklist_delete.md): Deletes an entry of the Postfix blacklist.
- [mail_blacklist_get](mail_blacklist_get.md): Returns an entry of the Postfix blacklist.
- [mail_blacklist_update](mail_blacklist_update.md): Changes an entry of the Postfix blacklist.
- [mail_catchall_add](mail_catchall_add.md): Adds a catchall: the mail to all addresses of a domain that have no mailbox, alias or forward goes to one
- [mail_catchall_delete](mail_catchall_delete.md): Deletes a catchall.
- [mail_catchall_get](mail_catchall_get.md): Returns a catchall.
- [mail_catchall_update](mail_catchall_update.md): Changes a catchall.
- [mail_domain_add](mail_domain_add.md): Adds a mail domain.
- [mail_domain_delete](mail_domain_delete.md): Deletes a mail domain.
- [mail_domain_get](mail_domain_get.md): Returns a mail domain.
- [mail_domain_get_by_domain](mail_domain_get_by_domain.md): Returns the mail domain records with the given domain name.
- [mail_domain_set_status](mail_domain_set_status.md): Activates or deactivates a mail domain.
- [mail_domain_update](mail_domain_update.md): Changes a mail domain.
- [mail_fetchmail_add](mail_fetchmail_add.md): Adds a fetchmail account: the server fetches the mail of an external POP3 or IMAP account into a mailbox.
- [mail_fetchmail_delete](mail_fetchmail_delete.md): Deletes a fetchmail account.
- [mail_fetchmail_get](mail_fetchmail_get.md): Returns a fetchmail account.
- [mail_fetchmail_update](mail_fetchmail_update.md): Changes a fetchmail account.
- [mail_filter_add](mail_filter_add.md): Adds a Postfix content filter (a header or body check of the mail server).
- [mail_filter_delete](mail_filter_delete.md): Deletes a Postfix content filter.
- [mail_filter_get](mail_filter_get.md): Returns a Postfix content filter.
- [mail_filter_update](mail_filter_update.md): Changes a Postfix content filter.
- [mail_forward_add](mail_forward_add.md): Adds an email forward: the mail to the source address is sent on to one or more addresses.
- [mail_forward_delete](mail_forward_delete.md): Deletes an email forward.
- [mail_forward_get](mail_forward_get.md): Returns an email forward.
- [mail_forward_update](mail_forward_update.md): Changes an email forward.
- [mail_mailinglist_add](mail_mailinglist_add.md): Adds a mailing list (Mailman).
- [mail_mailinglist_delete](mail_mailinglist_delete.md): Deletes a mailing list.
- [mail_mailinglist_get](mail_mailinglist_get.md): Returns a mailing list.
- [mail_mailinglist_update](mail_mailinglist_update.md): Changes a mailing list.
- [mail_policy_add](mail_policy_add.md): Adds a spamfilter policy (Amavis and Rspamd settings for the spamfilter users that use it).
- [mail_policy_delete](mail_policy_delete.md): Deletes a spamfilter policy.
- [mail_policy_get](mail_policy_get.md): Returns a spamfilter policy.
- [mail_policy_update](mail_policy_update.md): Changes a spamfilter policy.
- [mail_relay_domain_add](mail_relay_domain_add.md): Adds a relay domain: a domain the server accepts mail for and relays.
- [mail_relay_domain_delete](mail_relay_domain_delete.md): Deletes a relay domain.
- [mail_relay_domain_get](mail_relay_domain_get.md): Returns a relay domain.
- [mail_relay_domain_update](mail_relay_domain_update.md): Changes a relay domain.
- [mail_relay_recipient_add](mail_relay_recipient_add.md): Adds a relay recipient: an address or domain the server accepts mail for and relays.
- [mail_relay_recipient_delete](mail_relay_recipient_delete.md): Deletes a relay recipient.
- [mail_relay_recipient_get](mail_relay_recipient_get.md): Returns a relay recipient.
- [mail_relay_recipient_update](mail_relay_recipient_update.md): Changes a relay recipient.
- [mail_spamfilter_blacklist_add](mail_spamfilter_blacklist_add.md): Adds a spamfilter blacklist entry: mail from the address is always handled as spam for the spamfilter user.
- [mail_spamfilter_blacklist_delete](mail_spamfilter_blacklist_delete.md): Deletes a spamfilter blacklist entry.
- [mail_spamfilter_blacklist_get](mail_spamfilter_blacklist_get.md): Returns a spamfilter blacklist entry.
- [mail_spamfilter_blacklist_update](mail_spamfilter_blacklist_update.md): Changes a spamfilter blacklist entry.
- [mail_spamfilter_user_add](mail_spamfilter_user_add.md): Adds a spamfilter user: the spamfilter policy and the white- and blacklists of a mailbox or domain.
- [mail_spamfilter_user_delete](mail_spamfilter_user_delete.md): Deletes a spamfilter user.
- [mail_spamfilter_user_get](mail_spamfilter_user_get.md): Returns a spamfilter user.
- [mail_spamfilter_user_update](mail_spamfilter_user_update.md): Changes a spamfilter user.
- [mail_spamfilter_whitelist_add](mail_spamfilter_whitelist_add.md): Adds a spamfilter whitelist entry: mail from the address is never handled as spam for the spamfilter user.
- [mail_spamfilter_whitelist_delete](mail_spamfilter_whitelist_delete.md): Deletes a spamfilter whitelist entry.
- [mail_spamfilter_whitelist_get](mail_spamfilter_whitelist_get.md): Returns a spamfilter whitelist entry.
- [mail_spamfilter_whitelist_update](mail_spamfilter_whitelist_update.md): Changes a spamfilter whitelist entry.
- [mail_transport_add](mail_transport_add.md): Adds a mail transport: the mail for a domain or address is delivered to another server.
- [mail_transport_delete](mail_transport_delete.md): Deletes a mail transport.
- [mail_transport_get](mail_transport_get.md): Returns a mail transport.
- [mail_transport_update](mail_transport_update.md): Changes a mail transport.
- [mail_user_add](mail_user_add.md): Adds a mailbox.
- [mail_user_backup](mail_user_backup.md): Restores or deletes a backup of a mailbox.
- [mail_user_backup_list](mail_user_backup_list.md): Returns the backups of the mailboxes.
- [mail_user_delete](mail_user_delete.md): Deletes a mailbox.
- [mail_user_filter_add](mail_user_filter_add.md): Adds a filter rule to a mailbox (Sieve).
- [mail_user_filter_delete](mail_user_filter_delete.md): Deletes a filter rule of a mailbox.
- [mail_user_filter_get](mail_user_filter_get.md): Returns a filter rule of a mailbox.
- [mail_user_filter_update](mail_user_filter_update.md): Changes a filter rule of a mailbox.
- [mail_user_get](mail_user_get.md): Returns a mailbox.
- [mail_user_get_all_by_client](mail_user_get_all_by_client.md): Returns the mailboxes of a client.
- [mail_user_update](mail_user_update.md): Changes a mailbox.
- [mail_whitelist_add](mail_whitelist_add.md): Adds an entry to the Postfix whitelist (the access table of the mail server).
- [mail_whitelist_delete](mail_whitelist_delete.md): Deletes an entry of the Postfix whitelist.
- [mail_whitelist_get](mail_whitelist_get.md): Returns an entry of the Postfix whitelist.
- [mail_whitelist_update](mail_whitelist_update.md): Changes an entry of the Postfix whitelist.
- [mailquota_get_by_user](mailquota_get_by_user.md): Returns the mailboxes of a client with their quota and the used space.

## DNS

- [dns_a_add](dns_a_add.md): Adds an A record (the IPv4 address of a name) to a DNS zone.
- [dns_a_delete](dns_a_delete.md): Deletes an A record (the IPv4 address of a name).
- [dns_a_get](dns_a_get.md): Returns an A record (the IPv4 address of a name).
- [dns_a_update](dns_a_update.md): Changes an A record (the IPv4 address of a name).
- [dns_aaaa_add](dns_aaaa_add.md): Adds an AAAA record (the IPv6 address of a name) to a DNS zone.
- [dns_aaaa_delete](dns_aaaa_delete.md): Deletes an AAAA record (the IPv6 address of a name).
- [dns_aaaa_get](dns_aaaa_get.md): Returns an AAAA record (the IPv6 address of a name).
- [dns_aaaa_update](dns_aaaa_update.md): Changes an AAAA record (the IPv6 address of a name).
- [dns_alias_add](dns_alias_add.md): Adds an ALIAS record (another name for a host name; written as CNAME into BIND zone files, so not at the zone name) to a DNS zone.
- [dns_alias_delete](dns_alias_delete.md): Deletes an ALIAS record (another name for a host name; written as CNAME into BIND zone files, so not at the zone name).
- [dns_alias_get](dns_alias_get.md): Returns an ALIAS record (another name for a host name; written as CNAME into BIND zone files, so not at the zone name).
- [dns_alias_update](dns_alias_update.md): Changes an ALIAS record (another name for a host name; written as CNAME into BIND zone files, so not at the zone name).
- [dns_caa_add](dns_caa_add.md): Adds a CAA record (the certificate authorities that may issue certificates for the name) to a DNS zone.
- [dns_caa_delete](dns_caa_delete.md): Deletes a CAA record (the certificate authorities that may issue certificates for the name).
- [dns_caa_get](dns_caa_get.md): Returns a CAA record (the certificate authorities that may issue certificates for the name).
- [dns_caa_update](dns_caa_update.md): Changes a CAA record (the certificate authorities that may issue certificates for the name).
- [dns_cname_add](dns_cname_add.md): Adds a CNAME record (the name is an alias of another name) to a DNS zone.
- [dns_cname_delete](dns_cname_delete.md): Deletes a CNAME record (the name is an alias of another name).
- [dns_cname_get](dns_cname_get.md): Returns a CNAME record (the name is an alias of another name).
- [dns_cname_update](dns_cname_update.md): Changes a CNAME record (the name is an alias of another name).
- [dns_dname_add](dns_dname_add.md): Adds a DNAME record (redirects all names below the name to another domain) to a DNS zone.
- [dns_dname_delete](dns_dname_delete.md): Deletes a DNAME record (redirects all names below the name to another domain).
- [dns_dname_get](dns_dname_get.md): Returns a DNAME record (redirects all names below the name to another domain).
- [dns_dname_update](dns_dname_update.md): Changes a DNAME record (redirects all names below the name to another domain).
- [dns_ds_add](dns_ds_add.md): Adds a DS record (the DNSSEC key of a delegated subzone; the name needs NS records) to a DNS zone.
- [dns_ds_delete](dns_ds_delete.md): Deletes a DS record (the DNSSEC key of a delegated subzone; the name needs NS records).
- [dns_ds_get](dns_ds_get.md): Returns a DS record (the DNSSEC key of a delegated subzone; the name needs NS records).
- [dns_ds_update](dns_ds_update.md): Changes a DS record (the DNSSEC key of a delegated subzone; the name needs NS records).
- [dns_hinfo_add](dns_hinfo_add.md): Adds an HINFO record (CPU and operating system of a host) to a DNS zone.
- [dns_hinfo_delete](dns_hinfo_delete.md): Deletes an HINFO record (CPU and operating system of a host).
- [dns_hinfo_get](dns_hinfo_get.md): Returns an HINFO record (CPU and operating system of a host).
- [dns_hinfo_update](dns_hinfo_update.md): Changes an HINFO record (CPU and operating system of a host).
- [dns_loc_add](dns_loc_add.md): Adds a LOC record (the geographical location of a name) to a DNS zone.
- [dns_loc_delete](dns_loc_delete.md): Deletes a LOC record (the geographical location of a name).
- [dns_loc_get](dns_loc_get.md): Returns a LOC record (the geographical location of a name).
- [dns_loc_update](dns_loc_update.md): Changes a LOC record (the geographical location of a name).
- [dns_mx_add](dns_mx_add.md): Adds an MX record (a mail server of the name) to a DNS zone.
- [dns_mx_delete](dns_mx_delete.md): Deletes an MX record (a mail server of the name).
- [dns_mx_get](dns_mx_get.md): Returns an MX record (a mail server of the name).
- [dns_mx_update](dns_mx_update.md): Changes an MX record (a mail server of the name).
- [dns_naptr_add](dns_naptr_add.md): Adds a NAPTR record (a rewrite rule, e.g. for SIP or ENUM) to a DNS zone.
- [dns_naptr_delete](dns_naptr_delete.md): Deletes a NAPTR record (a rewrite rule, e.g. for SIP or ENUM).
- [dns_naptr_get](dns_naptr_get.md): Returns a NAPTR record (a rewrite rule, e.g. for SIP or ENUM).
- [dns_naptr_update](dns_naptr_update.md): Changes a NAPTR record (a rewrite rule, e.g. for SIP or ENUM).
- [dns_ns_add](dns_ns_add.md): Adds an NS record (a name server of the name; below the zone name it delegates a subzone) to a DNS zone.
- [dns_ns_delete](dns_ns_delete.md): Deletes an NS record (a name server of the name; below the zone name it delegates a subzone).
- [dns_ns_get](dns_ns_get.md): Returns an NS record (a name server of the name; below the zone name it delegates a subzone).
- [dns_ns_update](dns_ns_update.md): Changes an NS record (a name server of the name; below the zone name it delegates a subzone).
- [dns_ptr_add](dns_ptr_add.md): Adds a PTR record (the host name of an address; normally in a reverse zone like 2.0.192.in-addr.arpa.) to a DNS zone.
- [dns_ptr_delete](dns_ptr_delete.md): Deletes a PTR record (the host name of an address; normally in a reverse zone like 2.0.192.in-addr.arpa.).
- [dns_ptr_get](dns_ptr_get.md): Returns a PTR record (the host name of an address; normally in a reverse zone like 2.0.192.in-addr.arpa.).
- [dns_ptr_update](dns_ptr_update.md): Changes a PTR record (the host name of an address; normally in a reverse zone like 2.0.192.in-addr.arpa.).
- [dns_rp_add](dns_rp_add.md): Adds an RP record (the person responsible for the name) to a DNS zone.
- [dns_rp_delete](dns_rp_delete.md): Deletes an RP record (the person responsible for the name).
- [dns_rp_get](dns_rp_get.md): Returns an RP record (the person responsible for the name).
- [dns_rp_update](dns_rp_update.md): Changes an RP record (the person responsible for the name).
- [dns_rr_get_all_by_zone](dns_rr_get_all_by_zone.md): Returns all records of a primary DNS zone.
- [dns_slave_add](dns_slave_add.md): Adds a secondary DNS zone (the server transfers the zone from its primary name server).
- [dns_slave_delete](dns_slave_delete.md): Deletes a secondary DNS zone.
- [dns_slave_get](dns_slave_get.md): Returns a secondary DNS zone.
- [dns_slave_update](dns_slave_update.md): Changes a secondary DNS zone.
- [dns_srv_add](dns_srv_add.md): Adds an SRV record (the host and port of a service) to a DNS zone.
- [dns_srv_delete](dns_srv_delete.md): Deletes an SRV record (the host and port of a service).
- [dns_srv_get](dns_srv_get.md): Returns an SRV record (the host and port of a service).
- [dns_srv_update](dns_srv_update.md): Changes an SRV record (the host and port of a service).
- [dns_sshfp_add](dns_sshfp_add.md): Adds an SSHFP record (the fingerprint of an SSH host key) to a DNS zone.
- [dns_sshfp_delete](dns_sshfp_delete.md): Deletes an SSHFP record (the fingerprint of an SSH host key).
- [dns_sshfp_get](dns_sshfp_get.md): Returns an SSHFP record (the fingerprint of an SSH host key).
- [dns_sshfp_update](dns_sshfp_update.md): Changes an SSHFP record (the fingerprint of an SSH host key).
- [dns_templatezone_add](dns_templatezone_add.md): Creates a primary DNS zone with the records of a DNS template, like the DNS wizard of the panel.
- [dns_templatezone_get_all](dns_templatezone_get_all.md): Returns all DNS templates.
- [dns_tlsa_add](dns_tlsa_add.md): Adds a TLSA record (the certificate of a TLS service, DANE) to a DNS zone.
- [dns_tlsa_delete](dns_tlsa_delete.md): Deletes a TLSA record (the certificate of a TLS service, DANE).
- [dns_tlsa_get](dns_tlsa_get.md): Returns a TLSA record (the certificate of a TLS service, DANE).
- [dns_tlsa_update](dns_tlsa_update.md): Changes a TLSA record (the certificate of a TLS service, DANE).
- [dns_txt_add](dns_txt_add.md): Adds a TXT record (free text, e.g. a site verification) to a DNS zone.
- [dns_txt_delete](dns_txt_delete.md): Deletes a TXT record (free text, e.g. a site verification).
- [dns_txt_get](dns_txt_get.md): Returns a TXT record (free text, e.g. a site verification).
- [dns_txt_update](dns_txt_update.md): Changes a TXT record (free text, e.g. a site verification).
- [dns_zone_add](dns_zone_add.md): Adds a primary DNS zone (without records; dns_templatezone_add creates a zone with the records of a template).
- [dns_zone_delete](dns_zone_delete.md): Deletes a primary DNS zone with all its records.
- [dns_zone_get](dns_zone_get.md): Returns a primary DNS zone (the SOA record).
- [dns_zone_get_by_user](dns_zone_get_by_user.md): Returns the primary DNS zones of a client on a server.
- [dns_zone_get_id](dns_zone_get_id.md): Returns the ID of a primary DNS zone by its name.
- [dns_zone_set_dnssec](dns_zone_set_dnssec.md): Enables DNSSEC for a primary DNS zone and sets its algorithm.
- [dns_zone_set_status](dns_zone_set_status.md): Enables or disables a primary DNS zone.
- [dns_zone_update](dns_zone_update.md): Changes a primary DNS zone.

## Server and system

- [config_value_add](config_value_add.md): Adds an entry to the key/value store of ISPConfig (table sys_config), e.g. to keep settings of another
- [config_value_delete](config_value_delete.md): Deletes an entry of the key/value store of ISPConfig (table sys_config).
- [config_value_get](config_value_get.md): Reads an entry of the key/value store of ISPConfig (table sys_config).
- [config_value_replace](config_value_replace.md): Sets an entry of the key/value store of ISPConfig (table sys_config): adds it when it does not exist,
- [config_value_update](config_value_update.md): Changes the value of an entry of the key/value store of ISPConfig (table sys_config).
- [monitor_jobqueue_count](monitor_jobqueue_count.md): Counts the pending changes (datalog entries) that a server has not processed yet.
- [server_config_set](server_config_set.md): Sets a value of the configuration of a server (System > Server Config).
- [server_get](server_get.md): Reads the configuration of a server (System > Server Config).
- [server_get_all](server_get_all.md): Lists all servers.
- [server_get_app_version](server_get_app_version.md): Reads the ISPConfig version of the panel or of a server.
- [server_get_functions](server_get_functions.md): Reads the services of a server.
- [server_get_php_versions](server_get_php_versions.md): Lists the additional PHP versions of a server (System > Additional PHP Versions) for a PHP mode.
- [server_get_serverid_by_ip](server_get_serverid_by_ip.md): Finds the server that has an IP address (System > Server IP addresses).
- [server_get_serverid_by_name](server_get_serverid_by_name.md): Finds a server by its name.
- [server_ip_add](server_ip_add.md): Adds an IP address of a server (System > Server IP addresses). The addresses are offered for websites and the
- [server_ip_delete](server_ip_delete.md): Deletes an IP address of a server.
- [server_ip_get](server_ip_get.md): Reads an IP address of a server.
- [server_ip_update](server_ip_update.md): Changes an IP address of a server.
- [sys_datalog_get](sys_datalog_get.md): Reads a datalog entry: the record of a change that the servers apply (table, action, old and new values).
- [sys_datalog_get_by_tstamp](sys_datalog_get_by_tstamp.md): Reads the datalog entries (changes that the servers apply) since a point in time.
- [system_config_get](system_config_get.md): Reads the system configuration of the panel (System > Interface > Main Config).
- [system_config_set](system_config_set.md): Sets a value of the system configuration of the panel (System > Interface > Main Config).
- [update_record_permissions](update_record_permissions.md): Changes the owner and the permissions (sys_userid, sys_groupid, sys_perm_user, sys_perm_group) of records of

## Virtual servers (OpenVZ)

- [openvz_get_free_ip](openvz_get_free_ip.md): Finds a free IP address for a virtual server (an OpenVZ IP that is not reserved and not used by a virtual
- [openvz_ip_add](openvz_ip_add.md): Adds an IP address to the IP addresses for virtual servers (VServer > IP addresses).
- [openvz_ip_delete](openvz_ip_delete.md): Deletes an IP address for virtual servers.
- [openvz_ip_get](openvz_ip_get.md): Reads an IP address for virtual servers.
- [openvz_ip_update](openvz_ip_update.md): Changes an IP address for virtual servers.
- [openvz_ostemplate_add](openvz_ostemplate_add.md): Adds an OS template for virtual servers (VServer > OS Templates).
- [openvz_ostemplate_delete](openvz_ostemplate_delete.md): Deletes an OS template for virtual servers.
- [openvz_ostemplate_get](openvz_ostemplate_get.md): Reads an OS template for virtual servers.
- [openvz_ostemplate_update](openvz_ostemplate_update.md): Changes an OS template for virtual servers.
- [openvz_template_add](openvz_template_add.md): Adds a template for virtual servers (VServer > VM Templates): the resources and limits that virtual servers
- [openvz_template_delete](openvz_template_delete.md): Deletes a template for virtual servers.
- [openvz_template_get](openvz_template_get.md): Reads a template for virtual servers.
- [openvz_template_update](openvz_template_update.md): Changes a template for virtual servers. Existing virtual servers keep their values.
- [openvz_vm_add](openvz_vm_add.md): Adds a virtual server (OpenVZ container) as in the panel: it gets the next free VEID, the values of its VM
- [openvz_vm_add_from_template](openvz_vm_add_from_template.md): Adds a virtual server from an OS template and a VM template. It gets a free OpenVZ IP address, the next free
- [openvz_vm_delete](openvz_vm_delete.md): Deletes a virtual server. Its IP addresses become free.
- [openvz_vm_get](openvz_vm_get.md): Reads a virtual server.
- [openvz_vm_get_by_client](openvz_vm_get_by_client.md): Lists the virtual servers of a client.
- [openvz_vm_restart](openvz_vm_restart.md): Restarts a virtual server. The action is queued and run by the server.
- [openvz_vm_start](openvz_vm_start.md): Starts a virtual server. The action is queued and run by the server.
- [openvz_vm_stop](openvz_vm_stop.md): Stops a virtual server. The action is queued and run by the server.
- [openvz_vm_update](openvz_vm_update.md): Changes a virtual server. The OpenVZ config is written again; a new template_id copies the values of that VM
