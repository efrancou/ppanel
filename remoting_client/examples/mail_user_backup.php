<?php
/**
 * mail_user_backup
 *
 * Restores or deletes a backup of a mailbox.
 *
 * Parameters:
 * - session_id: the session ID returned by login
 * - primary_id: the ID of the backup (backup_id from mail_user_backup_list)
 * - action_type: 'backup_restore_mail' (restore the mail of the backup into the mailbox) or 'backup_delete_mail'
 *   (delete the backup)
 *
 * Returns: true when the action was added for the server.
 *
 * Notes: Needs the remote permission "Mail Backup functions". The server runs the action with its next job run; an
 * action of the same type for the backup that is still pending is refused (duplicate_action).
 */

require 'soap_config.php';

$client = new SoapClient(null, $soap_options);

try {
	$session_id = $client->login($username, $password);
	echo "Logged in. Session ID: $session_id\n";

	//* Set the function parameters.
	$primary_id = 1;
	$action_type = 'backup_restore_mail'; // 'backup_restore_mail' or 'backup_delete_mail'

	$action_added = $client->mail_user_backup($session_id, $primary_id, $action_type);
	echo "Action added: " . ($action_added ? 'yes' : 'no') . "\n";

	$client->logout($session_id);
	echo "Logged out.\n";
} catch (SoapFault $e) {
	echo $client->__getLastResponse();
	die('SOAP Error: ' . $e->getMessage() . "\n");
}
