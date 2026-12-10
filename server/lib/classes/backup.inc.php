<?php

/*
Copyright (c) 2007, Till Brehm, projektfarm Gmbh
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

/**
 * Class backup
 * All code that makes actual backup and restore of web files and database is here.
 * @author Ramil Valitov <ramilvalitov@gmail.com>
 * @author Jorge Muñoz <elgeorge2k@gmail.com> (Repository addition)
 * @see backup::run_backup() to run a single backup
 * @see backup::run_all_backups() to run all backups
 * @see backup::restoreBackupDatabase() to restore a database
 * @see backup::restoreBackupWebFiles() to restore web files
 */
class backup
{
    /**
     * Returns file extension for specified backup format
     * @param string $format backup format
     * @return string|null
     * @author Ramil Valitov <ramilvalitov@gmail.com>
     */
    protected static function getBackupDbExtension($format)
    {
        $prefix = '.sql';
        switch ($format) {
            case 'gzip':
                return $prefix . '.gz';
            case 'bzip2':
                return $prefix . '.bz2';
            case 'xz':
                return $prefix . '.xz';
            case 'zip':
            case 'zip_bzip2':
                return '.zip';
            case 'rar':
                return '.rar';
        }
        if (strpos($format, "7z_") === 0) {
            return $prefix . '.7z';
        }
        return null;
    }

    /**
     * Returns file extension for specified backup format
     * @param string $format backup format
     * @return string|null
     * @author Ramil Valitov <ramilvalitov@gmail.com>
     */
    protected static function getBackupWebExtension($format)
    {
        switch ($format) {
            case 'tar_gzip':
                return '.tar.gz';
            case 'tar_bzip2':
                return '.tar.bz2';
            case 'tar_xz':
                return '.tar.xz';
            case 'zip':
            case 'zip_bzip2':
                return '.zip';
            case 'rar':
                return '.rar';
        }
        if (strpos($format, "tar_7z_") === 0) {
            return '.tar.7z';
        }
        return null;
    }
    /**
     * Checks whatever a backup mode is for a repository
     * @param $mode Backup mode
     * @return bool
     * @author Jorge Muñoz <elgeorge2k@gmail.com>
     */
    protected static function backupModeIsRepos($mode)
    {
        return 'borg' === $mode;
    }

    /**
     * Secures the backup directory for a website by setting proper ownership and permissions.
     * This prevents web users from creating symlinks in the backup directory (security fix).
     * The backup directory should be owned by root with the client group, permissions 750.
     * @param string $backup_path Full path to the backup directory
     * @param string $group The group name (client group)
     * @return bool true on success
     */
    protected static function secureBackupDir($backup_path, $group, $protection_already_disabled = false)
    {
        global $app;

        if (empty($backup_path) || !is_dir($backup_path)) {
            return false;
        }

        $current_owner = fileowner($backup_path);
        $current_perms = fileperms($backup_path) & 0777;

        if ($current_owner !== 0 || $current_perms !== 0750) {
            if (!$protection_already_disabled) {
                $app->system->web_folder_protection(dirname($backup_path), false);
            }
            $app->log('Securing backup directory ' . $backup_path . ' (owner: root, group: ' . $group . ', perms: 750)', LOGLEVEL_DEBUG);
            chown($backup_path, 'root');
            chgrp($backup_path, $group);
            chmod($backup_path, 0750);
            if (!$protection_already_disabled) {
                $app->system->web_folder_protection(dirname($backup_path), true);
            }
        }

        return true;
    }

    /**
     * Unmounts the log bind mount for a website before restore.
     * The log directory is bind-mounted from /var/log/ispconfig/httpd/$domain to $web_root/log.
     * @param string $web_root The document root of the website
     * @return bool true if unmounted or was not mounted
     */
    protected static function unmountLogDir($web_root)
    {
        global $app;

        $log_dir = $web_root . '/log';
        if (!is_dir($log_dir)) {
            return true;
        }

        //* Check if log directory is a mountpoint
        exec('mountpoint -q ' . escapeshellarg($log_dir), $output, $retval);
        if ($retval !== 0) {
            return true;  //* Not a mountpoint
        }

        $app->log('Unmounting log directory ' . $log_dir . ' before restore', LOGLEVEL_DEBUG);
        $app->system->exec_safe('umount ?', $log_dir);
        return ($app->system->last_exec_retcode() === 0);
    }

    /**
     * Remounts the log bind mount for a website after restore.
     * @param string $web_root The document root of the website
     * @param string $domain The domain name for the log source path
     * @return bool true if mounted successfully
     */
    protected static function remountLogDir($web_root, $domain)
    {
        global $app;

        $log_dir = $web_root . '/log';
        $log_source = '/var/log/ispconfig/httpd/' . $domain;

        if (!is_dir($log_dir) || !is_dir($log_source)) {
            return false;
        }

        //* Check if already mounted
        exec('mountpoint -q ' . escapeshellarg($log_dir), $output, $retval);
        if ($retval === 0) {
            return true;  //* Already mounted
        }

        $app->log('Remounting log directory ' . $log_dir . ' after restore', LOGLEVEL_DEBUG);
        $app->system->exec_safe('mount --bind ? ?', $log_source, $log_dir);
        return ($app->system->last_exec_retcode() === 0);
    }

    /**
     * Ensures the required web directory structure exists after restore.
     * This prevents a malicious or misconfigured backup from breaking the website.
     * Also fixes web root permissions which may be altered by rsync.
     * @param string $web_root The document root of the website
     * @param string $web_user The system user for the website
     * @param string $web_group The system group for the website
     * @return void
     */
    protected static function ensureWebDirectoryStructure($web_root, $web_user, $web_group)
    {
        global $app;

        //* Safety checks to prevent attacks via malicious database entries
        //* Validate web_root is a safe path (must be under /var/www/ with no path traversal)
        if (empty($web_root) || strpos($web_root, '..') !== false || !preg_match('#^/var/www/[a-zA-Z0-9._/-]+$#', $web_root)) {
            $app->log('Invalid web_root path in ensureWebDirectoryStructure: ' . $web_root, LOGLEVEL_ERROR);
            return;
        }

        //* Check that web_root is not a symlink (could be used to attack other directories)
        if (is_link($web_root)) {
            $app->log('web_root is a symlink, refusing to modify: ' . $web_root, LOGLEVEL_ERROR);
            return;
        }

        //* Verify web_root exists and is a directory
        if (!is_dir($web_root)) {
            $app->log('web_root does not exist or is not a directory: ' . $web_root, LOGLEVEL_ERROR);
            return;
        }

        //* Fix web root permissions (rsync may change them based on temp directory)
        $app->system->chmod($web_root, 0755);
        $app->system->chown($web_root, 'root');
        $app->system->chgrp($web_root, 'root');

        //* Required directories with their ownership and permissions
        //* Format: 'dirname' => array('owner', 'group', 'perms')
        $required_dirs = array(
            'web'       => array($web_user, $web_group, 0710),
            'ssl'       => array('root', 'root', 0755),
            'cgi-bin'   => array($web_user, $web_group, 0755),
            'tmp'       => array($web_user, $web_group, 0770),
            'webdav'    => array($web_user, $web_group, 0710),
            'private'   => array($web_user, $web_group, 0710),
            'log'       => array('root', $web_group, 0750),
            'backup'    => array('root', $web_group, 0750),
            '.ssh'      => array($web_user, $web_group, 0700),
            '.composer' => array($web_user, $web_group, 0750),
        );

        foreach ($required_dirs as $dir => $props) {
            $full_path = $web_root . '/' . $dir;
            list($owner, $group, $perms) = $props;

            //* Skip if path is a symlink (could be attack vector)
            if (is_link($full_path)) {
                $app->log('Skipping symlink in ensureWebDirectoryStructure: ' . $full_path, LOGLEVEL_WARN);
                continue;
            }

            if (!is_dir($full_path)) {
                $app->log('Recreating missing directory ' . $full_path . ' after restore', LOGLEVEL_WARN);
                $app->system->mkdirpath($full_path, $perms, $owner, $group);
            }
        }
    }

    /**
     * Safely removes a file or symlink from the backup directory.
     * This is used before copying a backup file to ensure no symlink attack is possible.
     * @param string $filepath Full path to the file to remove
     * @return bool true if file was removed or didn't exist
     */
    protected static function safeRemoveBackupFile($filepath)
    {
        global $app;

        if (is_link($filepath)) {
            $app->log('Removing symlink in backup directory: ' . $filepath, LOGLEVEL_WARN);
            return unlink($filepath);
        } elseif (file_exists($filepath)) {
            return unlink($filepath);
        }
        return true;
    }

    /**
     * Checks that a backup file name is a plain name inside the backup directory
     * @param string $filename
     * @return bool
     */
    protected static function isBackupFilename($filename)
    {
        return $filename != '' && strpos($filename, '/') === false && $filename[0] != '.';
    }

    /**
     * Gets the current quota limits for a user.
     * Returns an array with soft and hard block limits, or null if quota is not enabled/available.
     * @param string $username The system username
     * @param string $web_root The web root path to determine filesystem
     * @return array|null Array with 'soft' and 'hard' keys (in 1K blocks), or null if no quota
     */
    protected static function getUserQuota($username, $web_root)
    {
        global $app;

        if (empty($username) || !$app->system->is_user($username)) {
            return null;
        }

        //* Determine filesystem type
        exec('df -T ' . escapeshellarg($web_root) . ' 2>/dev/null | tail -1', $df_output);
        if (empty($df_output[0])) {
            return null;
        }
        $parts = preg_split('/\s+/', $df_output[0]);
        $file_system = isset($parts[1]) ? $parts[1] : '';

        if ($file_system == 'xfs') {
            //* XFS quota
            exec('xfs_quota -x -c "quota -u ' . escapeshellarg($username) . '" 2>/dev/null', $quota_output);
            if (!empty($quota_output)) {
                foreach ($quota_output as $line) {
                    if (preg_match('/^\s*\S+\s+(\d+)\s+(\d+)\s+(\d+)/', $line, $matches)) {
                        return array(
                            'soft' => intval($matches[2]),  //* KiB like the 1K blocks of the standard quota
                            'hard' => intval($matches[3]),
                            'type' => 'xfs',
                            'device' => isset($parts[0]) ? $parts[0] : ''
                        );
                    }
                }
            }
        } else {
            //* Standard quota (ext3/ext4/etc)
            if (!$app->system->is_installed('repquota')) {
                return null;
            }
            exec('repquota -a -u -p 2>/dev/null', $quota_output);
            foreach ($quota_output as $line) {
                //* Parse repquota output: username -- blocks soft hard ...
                if (preg_match('/^(\S+)\s+[-+]+\s+(\d+)\s+(\d+)\s+(\d+)/', $line, $matches) && $matches[1] === $username) {
                    $soft = intval($matches[3]);
                    $hard = intval($matches[4]);
                    if ($soft > 0 || $hard > 0) {
                        return array(
                            'soft' => $soft,
                            'hard' => $hard,
                            'type' => 'standard'
                        );
                    }
                }
            }
        }

        return null;
    }

    /**
     * Temporarily doubles the quota for a user to allow for backup extraction.
     * Returns the original quota values so they can be restored later.
     * @param string $username The system username
     * @param string $web_root The web root path to determine filesystem
     * @return array|null Original quota values to pass to restoreUserQuota(), or null if no change needed
     */
    protected static function doubleUserQuota($username, $web_root)
    {
        global $app;

        $quota = self::getUserQuota($username, $web_root);
        if ($quota === null || ($quota['soft'] == 0 && $quota['hard'] == 0)) {
            return null;  //* No quota set, nothing to do
        }

        $new_soft = $quota['soft'] * 2;
        $new_hard = $quota['hard'] * 2;

        $app->log('Temporarily doubling quota for user ' . $username . ' (soft: ' . $quota['soft'] . ' -> ' . $new_soft . ', hard: ' . $quota['hard'] . ' -> ' . $new_hard . ')', LOGLEVEL_DEBUG);

        if ($quota['type'] == 'xfs') {
            $app->system->exec_safe("xfs_quota -x -c ? ?", "limit -u bsoft=" . $new_soft . "k bhard=" . $new_hard . "k " . $username, $quota['device']);
        } else {
            //* Standard quota uses blocks
            if ($app->system->is_installed('setquota')) {
                $app->system->exec_safe('setquota -u ? ? ? 0 0 -a 2>/dev/null', $username, $new_soft, $new_hard);
            }
        }

        return $quota;
    }

    /**
     * Restores the original quota for a user after backup extraction.
     * @param string $username The system username
     * @param array $original_quota The original quota values from doubleUserQuota()
     */
    protected static function restoreUserQuota($username, $original_quota)
    {
        global $app;

        if ($original_quota === null) {
            return;
        }

        $app->log('Restoring original quota for user ' . $username . ' (soft: ' . $original_quota['soft'] . ', hard: ' . $original_quota['hard'] . ')', LOGLEVEL_DEBUG);

        if ($original_quota['type'] == 'xfs') {
            $app->system->exec_safe("xfs_quota -x -c ? ?", "limit -u bsoft=" . $original_quota['soft'] . "k bhard=" . $original_quota['hard'] . "k " . $username, $original_quota['device']);
        } else {
            //* Standard quota uses blocks
            if ($app->system->is_installed('setquota')) {
                $app->system->exec_safe('setquota -u ? ? ? 0 0 -a 2>/dev/null', $username, $original_quota['soft'], $original_quota['hard']);
            }
        }
    }

    /**
     * Returns default backup format used in previous versions of ISPConfig
     * @param string $backup_mode can be 'userzip' or 'rootgz'
     * @param string $backup_type can be 'web' or 'mysql'
     * @return string
     * @author Ramil Valitov <ramilvalitov@gmail.com>
     */
    protected static function getDefaultBackupFormat($backup_mode, $backup_type)
    {
        //We have a backup from old version of ISPConfig
        switch ($backup_type) {
            case 'mysql':
                return 'gzip';
            case 'web':
                return ($backup_mode == 'userzip') ? 'zip' : 'tar_gzip';
        }
        return "";
    }

    /**
     * Returns the sed expression that sets the DEFINER of all objects in a dump to the database user of the database,
     * or an empty expression (stream unchanged) when the database has no user.
     * @param string $db_name
     * @return string
     */
    protected static function getRestoreDefinerFilter($db_name)
    {
        global $app, $conf;

        $db_user = $app->dbmaster->queryOneRecord("SELECT u.database_user FROM web_database AS d INNER JOIN web_database_user AS u ON (u.database_user_id = d.database_user_id) WHERE d.type = 'mysql' AND d.server_id = ? AND d.database_name = ?", $conf['server_id'], $db_name);
        if (!is_array($db_user) || $db_user['database_user'] == '') {
            return '';
        }
        $user = addcslashes(str_replace('`', '``', $db_user['database_user']), '\\/&');

        //* the data lines of the dump (INSERT INTO) stay unchanged
        return '/^INSERT INTO /!s/DEFINER=`[^`]*`@`[^`]*`/DEFINER=`' . $user . '`@`localhost`/g';
    }

    /**
     * Restores a database backup.
     * The backup directory must be mounted before calling this method.
     * @param string $backup_format
     * @param string $password password for encrypted backup or empty string if archive is not encrypted
     * @param string $backup_dir
     * @param string $filename
     * @param string $backup_mode
     * @param string $backup_type
     * @return bool true if succeeded
     * @see backup_plugin::mount_backup_dir()
     * @author Ramil Valitov <ramilvalitov@gmail.com>
     * @author Jorge Muñoz <elgeorge2k@gmail.com>
     */
    public static function restoreBackupDatabase($backup_format, $password, $backup_dir, $filename, $backup_mode, $backup_type)
    {
        global $app;

        //* Load sql dump into db
        include 'lib/mysql_clientdb.conf';
        /** @var string $clientdb_host */
        /** @var string $clientdb_user */
        /** @var string $clientdb_password */
        $mysql_option_file = $app->system->create_mysql_option_file($clientdb_host, $clientdb_user, $clientdb_password);
        //* the dump is loaded as SQL only, without client commands and local files
        $mysql_load = 'LC_ALL=C sed -E ? | mysql --defaults-extra-file=? --binary-mode --local-infile=0 ?';
        $success = false;
        $command = null;
        if (self::backupModeIsRepos($backup_mode)) {

            $backup_archive = $filename;

            preg_match('@^(manual-)?db_(?P<db>.+)_\d{4}-\d{2}-\d{2}_\d{2}-\d{2}$@', $backup_archive, $matches);
            if (isset($matches['db']) && ! empty($matches['db'])) {
                $db_name = $matches['db'];
                $backup_repos_folder = self::getReposFolder($backup_mode, 'mysql', '_' . $db_name);
                $backup_repos_path = $backup_dir . '/' . $backup_repos_folder;
                $full_archive_path = $backup_repos_path . '::' . $backup_archive;

                $app->log('Restoring MySQL backup from archive ' . $backup_archive . ', backup mode "' . $backup_mode . '"', LOGLEVEL_DEBUG);

                $archives = self::getReposArchives($backup_mode, $backup_repos_path, $password);
            } else {
                $app->log('Failed to detect database name during restore of ' . $backup_archive, LOGLEVEL_ERROR);
                $db_name = null;
                $archives = null;
            }
            if (is_array($archives)) {
                if (in_array($backup_archive, $archives)) {
                    switch ($backup_mode) {
                        case "borg":
                            $command = self::getBorgCommand('borg extract --nobsdflags', $password);
                            $command .= " --stdout ? stdin | " . $mysql_load;
                            break;
                    }
                } else {
                    $app->log('Failed to process MySQL backup ' . $full_archive_path . ' because it does not exist', LOGLEVEL_ERROR);
                    $command = null;
                }
            }
            if (!empty($command)) {
                $app->system->exec_safe_pipefail($command, $full_archive_path, self::getRestoreDefinerFilter($db_name), $mysql_option_file, $db_name);
                $retval = $app->system->last_exec_retcode();
                if ($retval == 0) {
                    $app->log('Restored database backup ' . $full_archive_path, LOGLEVEL_DEBUG);
                    $success = true;
                } else {
                    $app->log('Failed to restore database backup ' . $full_archive_path . ', exit code ' . $retval, LOGLEVEL_ERROR);
                }
            }
        } else {
            if (empty($backup_format)) {
                $backup_format = self::getDefaultBackupFormat($backup_mode, $backup_type);
            }
            $extension = self::getBackupDbExtension($backup_format);
            if (!empty($extension)) {
                //Replace dots for preg_match search
                $extension = str_replace('.', '\.', $extension);
            }
            $success = false;
            $full_filename = $backup_dir . '/' . $filename;

            $app->log('Restoring MySQL backup ' . $full_filename . ', backup format "' . $backup_format . '", backup mode "' . $backup_mode . '"', LOGLEVEL_DEBUG);

            preg_match('@^(manual-)?db_(?P<db>.+)_\d{4}-\d{2}-\d{2}_\d{2}-\d{2}' . $extension . '$@', $filename, $matches);
            if (!isset($matches['db']) || empty($matches['db'])) {
                $app->log('Failed to detect database name during restore of ' . $full_filename, LOGLEVEL_ERROR);
                $db_name = null;
            } else {
                $db_name = $matches['db'];
            }

            if ( ! empty($db_name)) {
                $file_check = file_exists($full_filename) && !is_link($full_filename) && !empty($extension);
                if ( ! $file_check) {
                    $app->log('Archive test failed for ' . $full_filename, LOGLEVEL_WARN);
                }
            } else {
                $file_check = false;
            }
            if ($file_check) {
                switch ($backup_format) {
                    case "gzip":
                        $command = "gunzip --stdout ? | " . $mysql_load;
                        break;
                    case "zip":
                    case "zip_bzip2":
                        $command = "unzip -qq -p -P " . self::getShellPassword($password) . " ? | " . $mysql_load;
                        break;
                    case "bzip2":
                        $command = "bunzip2 -q -c ? | " . $mysql_load;
                        break;
                    case "xz":
                        $command = "unxz -q -q -c ? | " . $mysql_load;
                        break;
                    case "rar":
                        //First, test that the archive is correct and we have a correct password
                        $options = self::getUnrarOptions($password);
                        $app->system->exec_safe("rar t " . $options . " ?", $full_filename);
                        if ($app->system->last_exec_retcode() == 0) {
                            $app->log('Archive test passed for ' . $full_filename, LOGLEVEL_DEBUG);
                            $command = "rar p " . $options . " ? | " . $mysql_load;
                        }
                        break;
                }
                if (strpos($backup_format, "7z_") === 0) {
                    $options = self::get7zDecompressOptions($password);
                    //First, test that the archive is correct and we have a correct password
                    $app->system->exec_safe("7z t " . $options . " ?", $full_filename);
                    if ($app->system->last_exec_retcode() == 0) {
                        $app->log('Archive test passed for ' . $full_filename, LOGLEVEL_DEBUG);
                        $command = "7z x " . $options . " -so ? | " . $mysql_load;
                    } else
                        $command = null;
                }
            }
            if (!empty($command)) {
                $app->system->exec_safe_pipefail($command, $full_filename, self::getRestoreDefinerFilter($db_name), $mysql_option_file, $db_name);
                $retval = $app->system->last_exec_retcode();
                if ($retval == 0) {
                    $app->log('Restored MySQL backup ' . $full_filename, LOGLEVEL_DEBUG);
                    $success = true;
                } else {
                    $app->log('Failed to restore MySQL backup ' . $full_filename . ', exit code ' . $retval, LOGLEVEL_ERROR);
                }
            }
        }
        if ($mysql_option_file) unlink($mysql_option_file);
        unset($clientdb_host);
        unset($clientdb_user);
        unset($clientdb_password);

        return $success;
    }

    /**
     * Restores web files backup.
     * The backup directory must be mounted before calling this method.
     * @param string $backup_format
     * @param string $password password for encrypted backup or empty string if archive is not encrypted
     * @param string $backup_dir
     * @param string $filename
     * @param string $backup_mode
     * @param string $backup_type
     * @param string $web_root
     * @param string $web_user
     * @param string $web_group
     * @param string $domain The domain name (used for log directory remount)
     * @param string $backup_excludes comma separated backup excludes of the website
     * @return bool true if succeed
     * @see backup_plugin::mount_backup_dir()
     * @author Ramil Valitov <ramilvalitov@gmail.com>
     * @author Jorge Muñoz <elgeorge2k@gmail.com>
     */
    public static function restoreBackupWebFiles($backup_format, $password, $backup_dir, $filename, $backup_mode, $backup_type, $web_root, $web_user, $web_group, $domain = '', $backup_excludes = '')
    {
        global $app;

        $result = false;

        //* The restore leaves alone what the backups exclude: system and jail directories, /backup* and the excludes of the website
        $rsync_excludes = "--exclude='/backup*' --exclude=/log --exclude=/ssl --exclude=/tmp --exclude=/bin --exclude=/dev --exclude=/etc --exclude=/lib --exclude=/lib32 --exclude=/lib64 --exclude=/opt --exclude=/sys --exclude=/usr --exclude=/var --exclude=/proc --exclude=/run";
        foreach (explode(',', $backup_excludes) as $exclude) {
            $exclude = trim($exclude);
            if ($exclude == '') continue;
            //* tar patterns start with ./, rsync anchors them with /
            if (substr($exclude, 0, 2) == './') $exclude = substr($exclude, 1);
            $rsync_excludes .= ' --exclude=' . escapeshellarg($exclude);
        }

        $app->system->web_folder_protection($web_root, false);

        //* Security: Ensure backup directory has correct ownership (root:group, 750)
        $web_backup_dir = $web_root . '/backup';
        self::secureBackupDir($web_backup_dir, $web_group, true);

        //* Unmount log bind mount before restore to avoid "Device busy" errors
        self::unmountLogDir($web_root);

        if (self::backupModeIsRepos($backup_mode)) {
            $backup_archive = $filename;
            $backup_repos_folder = self::getReposFolder($backup_mode, 'web');
            $backup_repos_path = $backup_dir . '/' . $backup_repos_folder;
            $full_archive_path = $backup_repos_path . '::' . $backup_archive;

            $app->log('Restoring web backup archive ' . $full_archive_path . ', backup mode "' . $backup_mode . '"', LOGLEVEL_DEBUG);

            $archives = self::getReposArchives($backup_mode, $backup_repos_path, $password);
            if (is_array($archives) && in_array($backup_archive, $archives)) {
                //* Security: Use borg mount + rsync with --safe-links to restore safely
                //* This avoids quota issues (no temp extraction) and prevents symlink attacks
                //* Use ISPConfig's secure temp directory instead of /tmp for security
                $tmp_mount_dir = '/usr/local/ispconfig/server/temp/.borg_mount_' . uniqid();

                if (mkdir($tmp_mount_dir, 0700)) {
                    $success = false;
                    switch ($backup_mode) {
                        case "borg":
                            //* Mount the borg archive read-only (borg mount daemonizes by default)
                            $app->system->exec_safe('borg mount ? ?', $full_archive_path, $tmp_mount_dir);
                            $mount_retval = $app->system->last_exec_retcode();
                            
                            //* Check if mount succeeded
                            if ($mount_retval === 0) {
                                exec('mountpoint -q ' . escapeshellarg($tmp_mount_dir), $output, $mount_check);
                                if ($mount_check === 0) {
                                    $success = true;
                                } else {
                                    $app->log('borg mount returned success but mountpoint check failed for ' . $full_archive_path, LOGLEVEL_ERROR);
                                }
                            } else {
                                $app->log('Failed to mount borg archive ' . $full_archive_path . ', exit code ' . $mount_retval, LOGLEVEL_ERROR);
                            }
                            break;
                    }
                    if ($success) {
                        //* Two-pass rsync for safety:
                        //* 1. First pass: copy files without --delete (safe, won't remove anything)
                        //* 2. Second pass: only if first succeeds, run with --delete to clean up old files
                        //* This prevents data loss if rsync fails mid-transfer
                        //* Use --safe-links to ignore symlinks pointing outside the tree
                        //* Exclude system directories that are not part of the backup but managed by ISPConfig
                        //* Also exclude chroot jail directories (bin, dev, etc, lib, usr, var, etc.)
                        $app->system->exec_safe('rsync -a --safe-links --no-D --chmod=Fug-s ' . $rsync_excludes . ' ?/ ?/', $tmp_mount_dir, $web_root);
                        $rsync_retval = $app->system->last_exec_retcode();
                        if ($rsync_retval == 0) {
                            //* First pass succeeded, now run with --delete to remove old files
                            $app->system->exec_safe('rsync -a --delete --safe-links --no-D --chmod=Fug-s ' . $rsync_excludes . ' ?/ ?/', $tmp_mount_dir, $web_root);
                            $rsync_retval = $app->system->last_exec_retcode();
                            if ($rsync_retval == 0) {
                                $app->log('Restored web backup ' . $full_archive_path . ' via secure rsync', LOGLEVEL_DEBUG);
                                $result = true;
                            } else {
                                //* Delete pass failed but files were copied - partial success
                                $app->log('rsync delete pass failed for ' . $full_archive_path . ', exit code ' . $rsync_retval . ' - files restored but old files may remain', LOGLEVEL_WARN);
                                $result = true;
                            }
                        } else {
                            $app->log('rsync failed during restore of ' . $full_archive_path . ', exit code ' . $rsync_retval, LOGLEVEL_ERROR);
                        }
                        //* Unmount borg
                        $app->system->exec_safe('borg umount ?', $tmp_mount_dir);
                    }
                    @rmdir($tmp_mount_dir);
                } else {
                    $app->log('Failed to create temporary mount directory ' . $tmp_mount_dir, LOGLEVEL_ERROR);
                }
            } else {
                $app->log('Web backup archive does not exist ' . $full_archive_path, LOGLEVEL_ERROR);
            }

        } elseif ($backup_mode == 'userzip' || $backup_mode == 'rootgz') {

            if (empty($backup_format) || $backup_format == 'default') {
                $backup_format = self::getDefaultBackupFormat($backup_mode, $backup_type);
            }
            $full_filename = $backup_dir . '/' . $filename;

            $app->log('Restoring web backup ' . $full_filename . ', backup format "' . $backup_format . '", backup mode "' . $backup_mode . '"', LOGLEVEL_DEBUG);

            $user_mode = $backup_mode == 'userzip';

            if (file_exists($full_filename) && !is_link($full_filename) && $web_root != '' && $web_root != '/' && self::isBackupFilename($filename)) {
                $success = false;
                $retval = 0;

                if ($user_mode) {
                    //* User mode: extract to temp directory first, then rsync with --safe-links
                    //* This prevents symlink attacks where pre-existing symlinks in web_root could be exploited
                    $tmp_restore_dir = $web_backup_dir . '/.restore_tmp_' . uniqid();
                    $archive_file = $web_root . '/backup/' . basename($full_filename);
                    if (file_exists($archive_file)) rename($archive_file, $archive_file . '.bak');
                    copy($full_filename, $archive_file);
                    chgrp($archive_file, $web_group);

                    if (mkdir($tmp_restore_dir, 0755)) {
                        chown($tmp_restore_dir, $web_user);
                        chgrp($tmp_restore_dir, $web_group);

                        $user_prefix_cmd = 'sudo -u ' . escapeshellarg($web_user);
                        switch ($backup_format) {
                            case "tar_gzip":
                            case "tar_bzip2":
                            case "tar_xz":
                                //* test the whole archive first, a damaged archive restores nothing
                                $app->system->exec_safe($user_prefix_cmd . ' tar tf ? > /dev/null 2>&1', $archive_file);
                                if ($app->system->last_exec_retcode() == 0) {
                                    $command = $user_prefix_cmd . ' tar xf ? --directory ?';
                                    $app->system->exec_safe($command, $archive_file, $tmp_restore_dir);
                                    $retval = $app->system->last_exec_retcode();
                                    $success = ($retval == 0);
                                } else {
                                    $app->log('Archive test failed for ' . $full_filename, LOGLEVEL_WARN);
                                }
                                break;
                            case "zip":
                            case "zip_bzip2":
                                $app->system->exec_safe($user_prefix_cmd . ' unzip -tqq -P ' . self::getShellPassword($password) . ' ? > /dev/null 2>&1', $archive_file);
                                if ($app->system->last_exec_retcode() == 0) {
                                    $command = $user_prefix_cmd . ' unzip -qq -P ' . self::getShellPassword($password) . ' -o ? -d ? 2> /dev/null';
                                    $app->system->exec_safe($command, $archive_file, $tmp_restore_dir);
                                    $retval = $app->system->last_exec_retcode();
                                    $success = ($retval == 0);
                                } else {
                                    $app->log('Archive test failed for ' . $full_filename, LOGLEVEL_WARN);
                                }
                                break;
                            case 'rar':
                                $options = self::getUnRarOptions($password);
                                $command = $user_prefix_cmd . " rar t " . $options . " ? ?";
                                $app->system->exec_safe($command, $archive_file, $tmp_restore_dir . '/');
                                if ($app->system->last_exec_retcode() == 0) {
                                    $command = $user_prefix_cmd . " rar x " . $options . " ? ?";
                                    $app->system->exec_safe($command, $archive_file, $tmp_restore_dir . '/');
                                    $retval = $app->system->last_exec_retcode();
                                    $success = ($retval == 0 || $retval == 1 || $retval == 9);
                                }
                                break;
                        }
                        if (strpos($backup_format, "tar_7z_") === 0) {
                            $options = self::get7zDecompressOptions($password);
                            $command = $user_prefix_cmd . " 7z t " . $options . " ?";
                            $app->system->exec_safe($command, $archive_file);
                            if ($app->system->last_exec_retcode() == 0) {
                                $command = $user_prefix_cmd . " 7z x " . $options . " -so ? | " . $user_prefix_cmd . " tar xf - --directory ?";
                                $app->system->exec_safe_pipefail($command, $archive_file, $tmp_restore_dir);
                                $retval = $app->system->last_exec_retcode();
                                $success = ($retval == 0);
                            }
                        }

                        if ($success) {
                            //* Two-pass rsync for safety:
                            //* 1. First pass: copy files without --delete (safe, won't remove anything)
                            //* 2. Second pass: only if first succeeds, run with --delete to clean up old files
                            //* This prevents data loss if rsync fails mid-transfer
                            //* Use --safe-links to ignore symlinks pointing outside the tree
                            //* Exclude system directories that are not part of the backup but managed by ISPConfig
                            //* Also exclude chroot jail directories (bin, dev, etc, lib, usr, var, etc.)
                            //* Run as web user to prevent deleting root-owned directories
                            //* Note: rsync exit code 23 means some files/attrs couldn't be transferred (expected for
                            //* permission errors on root-owned dirs when running as web user) - treat as success
                            $app->system->exec_safe($user_prefix_cmd . ' rsync -a --safe-links ' . $rsync_excludes . ' ?/ ?/', $tmp_restore_dir, $web_root);
                            $rsync_retval = $app->system->last_exec_retcode();
                            if ($rsync_retval == 0 || $rsync_retval == 23) {
                                //* First pass succeeded, now run with --delete to remove old files
                                $app->system->exec_safe($user_prefix_cmd . ' rsync -a --delete --safe-links ' . $rsync_excludes . ' ?/ ?/', $tmp_restore_dir, $web_root);
                                $rsync_retval = $app->system->last_exec_retcode();
                                if ($rsync_retval == 0 || $rsync_retval == 23) {
                                    $app->log('Restored web backup ' . $full_filename . ' via secure rsync', LOGLEVEL_DEBUG);
                                    $result = true;
                                } else {
                                    //* Delete pass failed but files were copied - partial success
                                    $app->log('rsync delete pass failed for ' . $full_filename . ', exit code ' . $rsync_retval . ' - files restored but old files may remain', LOGLEVEL_WARN);
                                    $result = true;
                                }
                            } else {
                                $app->log('rsync failed during restore of ' . $full_filename . ', exit code ' . $rsync_retval, LOGLEVEL_ERROR);
                                $success = false;
                            }
                        } else {
                            $app->log('Failed to extract web backup ' . $full_filename . ', exit code ' . $retval, LOGLEVEL_ERROR);
                        }
                        //* Cleanup temporary directory
                        $app->system->exec_safe('rm -rf --one-file-system ?', $tmp_restore_dir);
                    } else {
                        $app->log('Failed to create temporary restore directory ' . $tmp_restore_dir, LOGLEVEL_ERROR);
                    }
                    unlink($archive_file);
                    if (file_exists($archive_file . '.bak')) rename($archive_file . '.bak', $archive_file);
                } else {
                    //* Root mode: extract to temporary directory first, then rsync with --safe-links
                    //* This prevents symlink attacks where malicious symlinks in the archive could
                    //* overwrite system files or where pre-existing symlinks in web_root could be exploited

                    //* Block zip/rar formats for rootgz mode - they don't preserve ownership
                    if (in_array($backup_format, array('zip', 'zip_bzip2', 'rar'))) {
                        $app->log('Backup format ' . $backup_format . ' is not supported for rootgz mode (does not preserve file ownership). Use tar formats instead.', LOGLEVEL_ERROR);
                        if (!empty($domain)) {
                            self::remountLogDir($web_root, $domain);
                        }
                        $app->system->web_folder_protection($web_root, true);
                        return false;
                    }

                    $tmp_restore_dir = $web_backup_dir . '/.restore_tmp_' . uniqid();

                    //* Temporarily double quota to accommodate temp extraction (files preserve original ownership)
                    $original_quota = self::doubleUserQuota($web_user, $web_root);

                    //* Extract into a subdirectory, the archive sets owner and mode of its top directory
                    $tmp_files_dir = $tmp_restore_dir . '/files';
                    if (mkdir($tmp_files_dir, 0700, true)) {
                        switch ($backup_format) {
                            case "tar_gzip":
                            case "tar_bzip2":
                            case "tar_xz":
                                //* test the whole archive first, a damaged archive restores nothing
                                $app->system->exec_safe('tar tf ? > /dev/null 2>&1', $full_filename);
                                if ($app->system->last_exec_retcode() == 0) {
                                    $command = 'tar xf ? --directory ?';
                                    $app->system->exec_safe($command, $full_filename, $tmp_files_dir);
                                    $retval = $app->system->last_exec_retcode();
                                    $success = ($retval == 0);
                                } else {
                                    $app->log('Archive test failed for ' . $full_filename, LOGLEVEL_WARN);
                                }
                                break;
                        }
                        if (strpos($backup_format, "tar_7z_") === 0) {
                            $options = self::get7zDecompressOptions($password);
                            $command = "7z t " . $options . " ?";
                            $app->system->exec_safe($command, $full_filename);
                            if ($app->system->last_exec_retcode() == 0) {
                                $app->log('Archive test passed for ' . $full_filename, LOGLEVEL_DEBUG);
                                $command = "7z x " . $options . " -so ? | tar xf - --directory ?";
                                $app->system->exec_safe_pipefail($command, $full_filename, $tmp_files_dir);
                                $retval = $app->system->last_exec_retcode();
                                $success = ($retval == 0);
                            } else {
                                $app->log('Archive test failed for ' . $full_filename, LOGLEVEL_DEBUG);
                            }
                        }

                        if ($success) {
                            //* Two-pass rsync for safety:
                            //* 1. First pass: copy files without --delete (safe, won't remove anything)
                            //* 2. Second pass: only if first succeeds, run with --delete to clean up old files
                            //* This prevents data loss if rsync fails mid-transfer
                            //* Use --safe-links to ignore symlinks pointing outside the tree
                            //* Exclude system directories that are not part of the backup but managed by ISPConfig
                            //* Also exclude chroot jail directories (bin, dev, etc, lib, usr, var, etc.)
                            $app->system->exec_safe('rsync -a --safe-links --no-D --chmod=Fug-s ' . $rsync_excludes . ' ?/ ?/', $tmp_files_dir, $web_root);
                            $rsync_retval = $app->system->last_exec_retcode();
                            if ($rsync_retval == 0) {
                                //* First pass succeeded, now run with --delete to remove old files
                                $app->system->exec_safe('rsync -a --delete --safe-links --no-D --chmod=Fug-s ' . $rsync_excludes . ' ?/ ?/', $tmp_files_dir, $web_root);
                                $rsync_retval = $app->system->last_exec_retcode();
                                if ($rsync_retval == 0) {
                                    $app->log('Restored web backup ' . $full_filename . ' via secure rsync', LOGLEVEL_DEBUG);
                                    $result = true;
                                } else {
                                    //* Delete pass failed but files were copied - partial success
                                    $app->log('rsync delete pass failed for ' . $full_filename . ', exit code ' . $rsync_retval . ' - files restored but old files may remain', LOGLEVEL_WARN);
                                    $result = true;
                                }
                            } else {
                                $app->log('rsync failed during restore of ' . $full_filename . ', exit code ' . $rsync_retval, LOGLEVEL_ERROR);
                                $success = false;
                            }
                        } else {
                            $app->log('Failed to extract web backup ' . $full_filename . ', exit code ' . $retval, LOGLEVEL_ERROR);
                        }
                        //* Cleanup temporary directory (--one-file-system prevents crossing filesystem boundaries)
                        $app->system->exec_safe('rm -rf --one-file-system ?', $tmp_restore_dir);

                        //* Restore original quota after cleanup
                        self::restoreUserQuota($web_user, $original_quota);
                    } else {
                        $app->log('Failed to create temporary restore directory ' . $tmp_restore_dir, LOGLEVEL_ERROR);
                        //* Restore original quota even if mkdir failed
                        self::restoreUserQuota($web_user, $original_quota);
                    }
                }

                if ($success && !$result) {
                    //* For user_mode, we didn't set result yet
                    $app->log('Restored web backup ' . $full_filename, LOGLEVEL_DEBUG);
                    $result = true;
                } elseif (!$success) {
                    $app->log('Failed to restore web backup ' . $full_filename . ', exit code ' . $retval, LOGLEVEL_ERROR);
                }
            }
        } else {
            $app->log('Failed to restore web backup ' . $filename . ', backup mode "' . $backup_mode . '" not recognized.', LOGLEVEL_DEBUG);
        }

        //* Ensure required web directory structure exists after restore
        //* This prevents a malicious or misconfigured backup from breaking the website
        self::ensureWebDirectoryStructure($web_root, $web_user, $web_group);

        //* Remount log bind mount after restore
        if (!empty($domain)) {
            self::remountLogDir($web_root, $domain);
        }

        $app->system->web_folder_protection($web_root, true);
        return $result;
    }

    /**
     * Deletes backup copy
     * @param string $backup_format
     * @param string $backup_password
     * @param string $backup_dir
     * @param string $filename
     * @param string $backup_mode
     * @param string $backup_type
     * @param int $domain_id
     * @param bool true on success
     * @author Jorge Muñoz <elgeorge2k@gmail.com>
     */
    public static function deleteBackup($backup_format, $backup_password, $backup_dir, $filename, $backup_mode, $backup_type, $domain_id) {
        global $app, $conf;
        $server_id = $conf['server_id'];
        $success = false;

        if (empty($backup_format) || $backup_format == 'default') {
            $backup_format = self::getDefaultBackupFormat($backup_mode, $backup_type);
        }
        if(self::backupModeIsRepos($backup_mode)) {
            $repos_password = '';
            $backup_archive = $filename;
            $backup_repos_folder = self::getBackupReposFolder($backup_mode, $backup_type);
            if ($backup_type != 'web') {
                preg_match('@^(manual-)?db_(?P<db>.+)_\d{4}-\d{2}-\d{2}_\d{2}-\d{2}$@', $backup_archive, $matches);
                if (!isset($matches['db']) || empty($matches['db'])) {
                    $app->log('Failed to detect database name during delete of ' . $backup_archive, LOGLEVEL_ERROR);
                    return false;
                }
                $db_name = $matches['db'];
                $backup_repos_folder .= '_' . $db_name;
            }
            $backup_repos_path = $backup_dir . '/' . $backup_repos_folder;
            $archives = self::getReposArchives($backup_mode, $backup_repos_path, $repos_password);
            if (is_array($archives) && in_array($backup_archive, $archives)) {
                $success = self::deleteArchive($backup_mode, $backup_repos_path, $backup_archive, $repos_password);
            } else {
                $success = true;
            }
        } else {
            if(self::isBackupFilename($filename) && file_exists($backup_dir.'/'.$filename)) {
                $success = unlink($backup_dir.'/'.$filename);
            } else {
                $success = true;
            }
        }
        if ($success) {
            $sql = "DELETE FROM web_backup WHERE server_id = ? AND parent_domain_id = ? AND filename = ?";
            $app->db->query($sql, $server_id, $domain_id, $filename);
            if($app->running_on_slaveserver())
                $app->dbmaster->query($sql, $server_id, $domain_id, $filename);
            $app->log($sql . ' - ' . json_encode([$server_id, $domain_id, $filename]), LOGLEVEL_DEBUG);
        }
        return $success;
    }
    /**
     * Downloads the backup copy
     * @param string $backup_format
     * @param string $password
     * @param string $backup_dir
     * @param string $filename
     * @param string $backup_mode
     * @param string $backup_type
     * @param array $domain web_domain record
     * @param bool true on success
     * @author Jorge Muñoz <elgeorge2k@gmail.com>
     */
    public static function downloadBackup($backup_format, $password, $backup_dir, $filename, $backup_mode, $backup_type, $domain)
    {
        global $app;

        $success = false;
        $web_backup_dir = $domain['document_root'] . '/backup';

        //* Security: Ensure backup directory has correct ownership (root:group, 750)
        //* This prevents web users from creating symlinks in the backup directory
        self::secureBackupDir($web_backup_dir, $domain['system_group']);

        if (self::backupModeIsRepos($backup_mode)) {
            $backup_archive = $filename;
            //When stored in repos, we first get target backup format to generate final download file
            $repos_password = '';
            $server_id = $domain['server_id'];
            $password = $domain['backup_encrypt'] == 'y' ? trim($domain['backup_password']) : '';
            $server_config = $app->getconf->get_server_config($server_id, 'server');
            $backup_tmp = trim($server_config['backup_tmp']);

            if ($backup_type == 'web') {
                $backup_format = $domain['backup_format_web'];
                if (empty($backup_format) || $backup_format == 'default') {
                    $backup_format = self::getDefaultBackupFormat($backup_mode, 'web');
                }
                $backup_repos_folder = self::getBackupReposFolder($backup_mode, 'web');
                $extension = self::getBackupWebExtension($backup_format);
            } else {
                if (preg_match('@^(manual-)?db_(?P<db>.+)_\d{4}-\d{2}-\d{2}_\d{2}-\d{2}$@', $backup_archive, $matches)) {
                    $db_name = $matches['db'];
                    $backup_format = $domain['backup_format_db'];
                    if (empty($backup_format)) {
                        $backup_format = self::getDefaultBackupFormat($backup_mode, $backup_type);
                    }
                    $backup_repos_folder = self::getBackupReposFolder($backup_mode, $backup_type) . '_' . $db_name;
                    $extension = self::getBackupDbExtension($backup_format);
                } else {
                    $app->log('Failed to detect database name during download of ' . $backup_archive, LOGLEVEL_ERROR);
                    $db_name = null;
                }
            }
            if ( ! empty($extension)) {
                $filename .= $extension;
                $backup_repos_path = $backup_dir . '/' . $backup_repos_folder;
                $full_archive_path = $backup_repos_path . '::' . $backup_archive;
                $archives = self::getReposArchives($backup_mode, $backup_repos_path, $repos_password);
            } else {
                $archives = null;
            }
            if (is_array($archives)) {
                if (in_array($backup_archive, $archives)) {
                    $app->log('Extracting ' . $backup_type . ' backup from repository archive '.$full_archive_path. ' to ' . $domain['document_root'].'/backup/' . $filename, LOGLEVEL_DEBUG);
                    //* The extracted files go into a new directory that only root can access
                    $tmp_dir = ($backup_tmp != '' ? $backup_tmp : sys_get_temp_dir()) . '/ispconfig-download-' . bin2hex(random_bytes(8));
                    if ( ! mkdir($tmp_dir, 0700)) {
                        $app->log('Could not create the temporary directory ' . $tmp_dir . ' for the download.', LOGLEVEL_ERROR);
                        $tmp_dir = null;
                    }
                    $tmp_extract = null;
                    if ($tmp_dir) switch ($backup_mode) {
                        case 'borg':
                            if ($backup_type == 'mysql') {
                                if (strpos($extension, '.sql.gz') === 0 || strpos($extension, '.sql.bz2') === 0) {
                                    //* .sql.gz and .sql.bz2 don't need a source file, so we can just pipe through the compression command
                                    $ccmd = strpos($extension, '.sql.gz') === 0 ? 'gzip' : 'bzip2';
                                    $command = self::getBorgCommand('borg extract', $repos_password) . ' --stdout ? stdin | ' . $ccmd . ' -c > ?';
                                    $app->system->exec_safe_pipefail($command, $full_archive_path, $domain['document_root'].'/backup/'.$filename);
                                    $success = $app->system->last_exec_retcode() == 0;
                                } else {
                                    $tmp_extract = $tmp_dir . '/' . $backup_archive . '.sql';
                                    $command = self::getBorgCommand('borg extract', $repos_password) . ' --stdout ? stdin > ?';
                                    $app->system->exec_safe($command, $full_archive_path, $tmp_extract);
                                }
                            } else {
                                if (strpos($extension, '.tar') === 0 && ($password == '' || strpos($extension, '.tar.7z') !== 0)) {
                                    //* .tar.gz, .tar.bz2, etc are supported via borg export-tar, if they don't need encryption
                                    $command = self::getBorgCommand('borg export-tar', $repos_password) . ' ? ?';
                                    $app->system->exec_safe($command, $full_archive_path, $domain['document_root'].'/backup/'.$filename);
                                    $success = $app->system->last_exec_retcode() == 0;
                                } else {
                                    $tmp_extract = $tmp_dir;
                                    $command = 'cd ? && ' . self::getBorgCommand('borg extract --nobsdflags', $repos_password) . ' ?';
                                    $app->system->exec_safe($command, $tmp_extract, $full_archive_path);
                                    if ($app->system->last_exec_retcode() != 0) {
                                        $app->log('Extraction of ' . $full_archive_path . ' into ' . $tmp_extract . ' failed.', LOGLEVEL_ERROR);
                                        $tmp_extract = null;
                                    }
                                }
                            }
                            break;
                    }
                    if ( ! empty($tmp_extract)) {
                        if (is_dir($tmp_extract)) {
                            $web_config = $app->getconf->get_server_config($server_id, 'web');
                            $http_server_user = $web_config['user'];
                            $success = self::runWebCompression($backup_format, [], 'rootgz', $tmp_extract, $domain['document_root'].'/backup/', $filename, $domain['system_user'], $domain['system_group'], $http_server_user, $backup_tmp, $password);
                        } else {
                            self::runDatabaseCompression($backup_format, dirname($tmp_extract), basename($tmp_extract), $filename, $backup_tmp, $password)
                                AND $success = rename(dirname($tmp_extract) . '/' . $filename, $domain['document_root'].'/backup/'. $filename);
                        }
                        if ( ! $success) {
                             $app->log('Failed to run compression of ' . $tmp_extract . ' into ' . $domain['document_root'].'/backup/' . $filename . ' failed.', LOGLEVEL_ERROR);
                        }
                    }
                    if ($tmp_dir) {
                        $app->system->exec_safe('rm -Rf ?', $tmp_dir);
                    }
                } else {
                    $app->log('Failed to find archive ' . $full_archive_path . ' for download', LOGLEVEL_ERROR);
                }
            }
            if ($success) {
                $app->log('Download of archive ' . $full_archive_path . ' into ' . $domain['document_root'].'/backup/'.$filename . ' succeeded.', LOGLEVEL_DEBUG);
            }
        }
        //* Copy the backup file to the backup folder of the website
        elseif(file_exists($backup_dir.'/'.$filename) && !is_link($backup_dir.'/'.$filename) && file_exists($web_backup_dir) && self::isBackupFilename($filename)) {
            //* Security: Remove any existing file or symlink before copying to prevent symlink attacks
            $target_file = $web_backup_dir . '/' . $filename;
            self::safeRemoveBackupFile($target_file);
            $success = copy($backup_dir.'/'.$filename, $target_file);
        }
        $target_file = $web_backup_dir . '/' . $filename;
        if (file_exists($target_file)) {
            //* Change backup file permissions - use lchown/lchgrp behavior via shell to not follow symlinks
            //* Although with secured backup dir, symlinks should not be possible anymore
            $app->system->exec_safe('chown -h ?:? ?', $domain['system_user'], $domain['system_group'], $target_file);
            chmod($target_file, 0640);
            $app->log('Ready ' . $target_file, LOGLEVEL_DEBUG);
            return true;
        } else {
            $app->log('Failed download of ' . $target_file, LOGLEVEL_ERROR);
            return false;
        }
    }


    /**
     * Returns a compression method, for example returns bzip2 for tar_7z_bzip2
     * @param string $format
     * @return false|string
     * @author Ramil Valitov <ramilvalitov@gmail.com>
     */
    protected static function getCompressionMethod($format)
    {
        $pos = strrpos($format, "_");
        return substr($format, $pos + 1);
    }

    /**
     * Returns default options for compressing rar
     * @param string $backup_tmp temporary directory that rar can use
     * @param string|null $password backup password if any
     * @return string options for rar
     */
    protected static function getRarOptions($backup_tmp, $password)
    {
        /**
         * All rar options are listed here:
         * https://documentation.help/WinRAR/HELPCommands.htm
         * https://documentation.help/WinRAR/HELPSwitches.htm
         * Some compression profiles and different versions of rar may use different default values, so it's better
         * to specify everything explicitly.
         * The difference between compression methods is not big in terms of file size, but is huge in terms of
         * CPU and RAM consumption. Therefore it makes sense only to use fastest the compression method.
         */
        $options = array(
            /**
             * Start with fastest compression method (least compressive)
             */
            '-m1',

            /**
             * Disable solid archiving.
             * Never use solid archive: it's very slow and requires to read and sort all files first
             */
            '-S-',

            /**
             * Ignore default profile and environment variables
             * https://documentation.help/WinRAR/HELPSwCFGm.htm
             */
            '-CFG-',

            /**
             *  Disable error messages output
             * https://documentation.help/WinRAR/HELPSwINUL.htm
             */
            '-inul',

            /**
             * Lock archive: this switch prevents any further archive modifications by rar
             * https://documentation.help/WinRAR/HELPSwK.htm
             */
            '-k',

            /**
             * Create archive in RAR 5.0 format
             * https://documentation.help/WinRAR/HELPSwMA.htm
             */
            '-ma',

            /**
             * Set dictionary size to 16Mb.
             * When archiving, rar needs about 6x memory of specified dictionary size.
             * https://documentation.help/WinRAR/HELPSwMD.htm
             */
            '-md16m',

            /**
             * Use only one CPU thread
             * https://documentation.help/WinRAR/HELPSwMT.htm
             */
            '-mt1',

            /**
             * Use this switch when archiving to save file security information and when extracting to restore it.
             * It stores file owner, group, file permissions and audit information.
             * https://documentation.help/WinRAR/HELPSwOW.htm
             */
            '-ow',

            /**
             * Overwrite all
             * https://documentation.help/WinRAR/HELPSwO.htm
             */
            '-o+',

            /**
             * Exclude base folder from names.
             * Required for correct directory structure inside archive
             * https://documentation.help/WinRAR/HELPSwEP1.htm
             */
            '-ep1',

            /**
             * Store symbolic links as links, not the files they point to
             * https://documentation.help/WinRAR/HELPSwOL.htm
             */
            '-ol',

            /**
             * Never add quick open information.
             * This information is useful only if you want to read the contents of archive (list of files).
             * Besides it can increase the archive size. As we need the archive only for future complete extraction,
             * there's no need to use this information at all.
             * https://documentation.help/WinRAR/HELPSwQO.htm
             */
            '-qo-',

            /**
             * Set lowest task priority (1) and 10ms sleep time between read/write operations.
             * https://documentation.help/WinRAR/HELPSwRI.htm
             */
            '-ri1:10',

            /**
             * Temporary folder
             * https://documentation.help/WinRAR/HELPSwW.htm
             */
            '-w' . escapeshellarg($backup_tmp),

            /**
             * Assume Yes on all queries
             * https://documentation.help/WinRAR/HELPSwY.htm
             */
            '-y',
        );

        $options = implode(" ", $options);

        if (!empty($password)) {
            /**
             * Encrypt both file data and headers
             * https://documentation.help/WinRAR/HELPSwHP.htm
             */
            $options .= ' -HP' . self::getShellPassword($password);
        }
        return $options;
    }

    /**
     * Returns default options for decompressing rar
     * @param string|null $password backup password if any
     * @return string options for rar
     */
    protected static function getUnRarOptions($password)
    {
        /**
         * All rar options are listed here:
         * https://documentation.help/WinRAR/HELPCommands.htm
         * https://documentation.help/WinRAR/HELPSwitches.htm
         * Some compression profiles and different versions of rar may use different default values, so it's better
         * to specify everything explicitly.
         * The difference between compression methods is not big in terms of file size, but is huge in terms of
         * CPU and RAM consumption. Therefore it makes sense only to use fastest the compression method.
         */
        $options = array(
            /**
             * Ignore default profile and environment variables
             * https://documentation.help/WinRAR/HELPSwCFGm.htm
             */
            '-CFG-',

            /**
             *  Disable error messages output
             * https://documentation.help/WinRAR/HELPSwINUL.htm
             */
            '-inul',

            /**
             * Use only one CPU thread
             * https://documentation.help/WinRAR/HELPSwMT.htm
             */
            '-mt1',

            /**
             * Use this switch when archiving to save file security information and when extracting to restore it.
             * It stores file owner, group, file permissions and audit information.
             * https://documentation.help/WinRAR/HELPSwOW.htm
             */
            '-ow',

            /**
             * Overwrite all
             * https://documentation.help/WinRAR/HELPSwO.htm
             */
            '-o+',

            /**
             * Set lowest task priority (1) and 10ms sleep time between read/write operations.
             * https://documentation.help/WinRAR/HELPSwRI.htm
             */
            '-ri1:10',

            /**
             * Assume Yes on all queries
             * https://documentation.help/WinRAR/HELPSwY.htm
             */
            '-y',
        );

        $options = implode(" ", $options);

        if (!empty($password)) {
            $options .= ' -P' . self::getShellPassword($password);
        }
        return $options;
    }

    /**
     * Returns compression options for 7z
     * @param string $format compression format used in 7z
     * @param string $password password if any
     * @return string
     */
    protected static function get7zCompressOptions($format, $password)
    {
        $method = self::getCompressionMethod($format);
        /**
         * List of 7z options is here:
         * https://linux.die.net/man/1/7z
         * https://sevenzip.osdn.jp/chm/cmdline/syntax.htm
         * https://sevenzip.osdn.jp/chm/cmdline/switches/
         */
        $options = array(
            /**
             * Use 7z format (container)
             */
            '-t7z',

            /**
             * Compression method (LZMA, LZMA2, etc.)
             * https://sevenzip.osdn.jp/chm/cmdline/switches/method.htm
             */
            '-m0=' . $method,

            /**
             * Fastest compression method
             */
            '-mx=1',

            /**
             * Disable solid mode
             */
            '-ms=off',

            /**
             * Disable multithread mode, use less CPU
             */
            '-mmt=off',

            /**
             * Disable multithread mode for filters, use less CPU
             */
            '-mmtf=off',

            /**
             * Disable progress indicator
             */
            '-bd',

            /**
             * Assume yes on all queries
             * https://sevenzip.osdn.jp/chm/cmdline/switches/yes.htm
             */
            '-y',
        );
        $options = implode(" ", $options);
        switch (strtoupper($method)) {
            case 'LZMA':
            case 'LZMA2':
                /**
                 * Dictionary size is 5Mb.
                 * 7z can use 12 times more RAM
                 */
                $options .= ' -md=5m';
                break;
            case 'PPMD':
                /**
                 * Dictionary size is 64Mb.
                 * It's the maximum RAM that 7z is allowed to use.
                 */
                $options .= ' -mmem=64m';
                break;
        }
        if (!empty($password)) {
            $options .= ' -mhe=on -p' . self::getShellPassword($password);
        }
        return $options;
    }

    /**
     * Returns decompression options for 7z
     * @param string $password password if any
     * @return string
     */
    protected static function get7zDecompressOptions($password)
    {
        /**
         * List of 7z options is here:
         * https://linux.die.net/man/1/7z
         * https://sevenzip.osdn.jp/chm/cmdline/syntax.htm
         * https://sevenzip.osdn.jp/chm/cmdline/switches/
         */
        $options = array(
            /**
             * Disable multithread mode, use less CPU
             */
            '-mmt=off',

            /**
             * Disable progress indicator
             */
            '-bd',

            /**
             * Assume yes on all queries
             * https://sevenzip.osdn.jp/chm/cmdline/switches/yes.htm
             */
            '-y',
        );
        $options = implode(" ", $options);
        if (!empty($password)) {
            $options .= ' -p' . self::getShellPassword($password);
        }
        return $options;
    }

    /**
     * Get borg command with password appended to the base command
     * @param $command Base command to add password to
     * @param $password Password to add
     * @param $is_new Specify if command is for a new borg repository initialization
     */
    protected static function getBorgCommand($command, $password, $is_new = false)
    {
        if ($password) {
            return ($is_new ? 'BORG_NEW_PASSPHRASE=' : 'BORG_PASSPHRASE=') . self::getShellPassword($password) . ' ' . $command;
        }
        return $command;
    }

    /**
     * Returns a shell expression that expands to the password
     * @param string $password
     * @return string
     */
    protected static function getShellPassword($password)
    {
        // base64 has no characters that the shell or exec_safe() placeholders interpret
        return '"$(echo ' . base64_encode($password) . ' | base64 -d)"';
    }
    /**
     * Obtains command line options for "borg create" command.
     * @param string $compression Compression options are validated and fixed if necessary.
     *      See: https://borgbackup.readthedocs.io/en/stable/internals/data-structures.html#compression
     * @return string
     * @author Jorge Muñoz <elgeorge2k@gmail.com>
     */
    protected static function getBorgCreateOptions($compression)
    {
        global $app;

        //* Validate compression

        $C = explode(',', $compression);
        if (count($C) > 2) {
            $app->log("Invalid compression option " . $C[2] . " from compression " . $compression . ".", LOGLEVEL_WARN);
            $compression = $C[0] . ',' . $C[1];
            $C = [$C[0], $C[1]];
        }
        if (count($C) > 1 && ! ctype_digit($C[1])) {
            $app->log("Invalid compression option " . $C[1] . " from compression " . $compression . ".", LOGLEVEL_WARN);
            $compression = $C[0];
            $C = [$C[0]];
        }

        switch ($C[0]) {
            case 'none':
            case 'lz4':
                if (count($C) > 1) {
                    $app->log("Invalid compression format " . $compression . '. Defaulting to ' . $C[0] . '.', LOGLEVEL_WARN);
                    $compression = $C[0];
                }
                break;
            case 'zstd':
                //* Check borg version
                list(,$ver) = explode(' ', exec('borg --version'));
                if (version_compare($ver, '1.1.4') < 0) {
                    $app->log("Current borg version " . $ver . " does not support compression format " . $compression . '. Defaulting to zlib.', LOGLEVEL_WARN);
                    $compression = 'zlib';
                } elseif (count($C) > 1 && ($C[1] < 1 || $C[1] > 22)) {
                    $app->log("Invalid compression format " . $compression . '. Defaulting to zstd.', LOGLEVEL_WARN);
                    $compression = 'zstd';
                }
                break;
            case 'zlib':
            case 'lzma':
                if (count($C) > 1 && ($C[1] < 0 || $C[1] > 9)) {
                    $app->log("Invalid compression format " . $compression . '. Defaulting to ' . $C[0] . '.', LOGLEVEL_WARN);
                    $compression = $C[0];
                }
                break;
            default:
                $app->log("Unsupported borg compression format " . $compression . '. Defaulting to zlib.', LOGLEVEL_WARN);
                $compression = 'zlib';
        }

        $options = array(
            /**
             * -C --compression
             */
            '-C ' . $compression,
            /**
             * Excludes directories that contain CACHEDIR.TAG
             */
            '--exclude-caches',
            /**
             * specify the chunker parameters (CHUNK_MIN_EXP, CHUNK_MAX_EXP, HASH_MASK_BITS, HASH_WINDOW_SIZE).
             * @see https://borgbackup.readthedocs.io/en/stable/internals/data-structures.html#chunker-details
             * Default: 19,23,21,4095
             */
            //'--chunker-params 19,23,21,4095',
        );
        $options = implode(" ", $options);
        return $options;
    }

    /**
     * Gets a list of repository archives
     * @param string $backup_mode
     * @param string $repos_path absolute path to repository
     * @param string $password repository password or empty string if none
     * @param string $list_format Supports either 'short' or 'json'
     * @return array
     * @author Jorge Muñoz <elgeorge2k@gmail.com>
     */
    protected static function getReposArchives($backup_mode, $repos_path, $password, $list_format = 'short')
    {
        global $app;
        if (self::isLinkedRepos($repos_path)) {
            return FALSE;
        }
        if ( ! is_dir($repos_path)) {
            $dbt = debug_backtrace();
            $dbt_info = $dbt[1]['file'] . ':' . $dbt[1]['line'];
            $app->log("Unknown path " . var_export($repos_path, TRUE)
                . ' called from ' . $dbt_info, LOGLEVEL_ERROR);
            return FALSE;
        }
        switch ($backup_mode) {
            case 'borg':

                $command = self::getBorgCommand('borg list', $password);

                if ($list_format == 'json') {
                    $command_opts = '--json';
                } else {
                    $command_opts = '--short';
                }

                $app->system->exec_safe($command . ' ' . $command_opts . ' ?', $repos_path);

                if ($app->system->last_exec_retcode() == 0) {
                    return array_map('trim', $app->system->last_exec_out());
                }
                break;
        }
        return FALSE;
    }

    /**
     * Clears expired backups.
     * The backup directory must be mounted before calling this method.
     * @param integer $server_id
     * @param integer $web_id id of the website
     * @param integer $max_backup_copies number of backup copies to keep, all files beyond the limit will be erased
     * @param string $backup_dir directory to scan
     * @return bool
     * @see backup_plugin::backups_garbage_collection() call this method first
     * @see backup_plugin::mount_backup_dir()
     * @author Ramil Valitov <ramilvalitov@gmail.com>
     * @author Jorge Muñoz <elgeorge2k@gmail.com>
     */
    protected static function clearBackups($server_id, $web_id, $max_backup_copies, $backup_dir, $prefix_list=null)
    {
        global $app;

        $server_config = $app->getconf->get_server_config($server_id, 'server');
        $backup_mode = $server_config['backup_mode'];
        //@todo obtain password from server config
        $password = NULL;

        $db_list = array($app->db);
        if ($app->running_on_slaveserver())
            array_push($db_list, $app->dbmaster);

        //* a backup belongs to a prefix only when the date follows the prefix directly
        $has_prefix = function ($name) use ($prefix_list) {
            if (is_null($prefix_list))
                return true;
            foreach ($prefix_list as $prefix) {
                if (preg_match('@^' . preg_quote($prefix, '@') . '\d{4}-\d{2}-\d{2}_\d{2}-\d{2}(\.|$)@', $name))
                    return true;
            }
            return false;
        };

        if ($backup_mode == "userzip" || $backup_mode == "rootgz") {
            $files = array_filter(self::get_files($backup_dir, $prefix_list), $has_prefix);
            usort($files, function ($a, $b) use ($backup_dir) {
                $time_a = filemtime($backup_dir . '/' . $a);
                $time_b = filemtime($backup_dir . '/' . $b);
                return ($time_a > $time_b) ? -1 : 1;
            });

            //Delete old files that are beyond the limit
            for ($n = $max_backup_copies; $n < sizeof($files); $n++) {
                $filename = $files[$n];
                $full_filename = $backup_dir . '/' . $filename;
                $app->log('Backup file ' . $full_filename . ' is beyond the limit of ' . $max_backup_copies . " copies and will be deleted from disk and database", LOGLEVEL_DEBUG);
                $sql = "DELETE FROM web_backup WHERE server_id = ? AND parent_domain_id = ? AND filename = ?";
                foreach ($db_list as $db) {
                    $db->query($sql, $server_id, $web_id, $filename);
                }
                @unlink($full_filename);
            }
        } elseif (self::backupModeIsRepos($backup_mode)) {
            $repos_archives = array_filter(self::getAllArchives($backup_dir, $backup_mode, $password, $prefix_list), function ($archive) use ($has_prefix) {
                return $has_prefix($archive['archive']);
            });
            usort($repos_archives, function ($a, $b)  {
                return ($a['created_at'] > $b['created_at']) ? -1 : 1;
            });
            //Delete old files that are beyond the limit
            for ($n = $max_backup_copies; $n < sizeof($repos_archives); $n++) {
                $archive = $repos_archives[$n];
                $app->log('Backup archive ' . $archive['archive'] . ' is beyond the limit of ' . $max_backup_copies . " copies and will be deleted from disk and database", LOGLEVEL_DEBUG);
                $sql = "DELETE FROM web_backup WHERE server_id = ? AND parent_domain_id = ? AND filename = ?";
                foreach ($db_list as $db) {
                    $db->query($sql, $server_id, $web_id, $archive['archive']);
                }
                $backup_repos_path = $backup_dir . '/' . $archive['repos'];
                self::deleteArchive($backup_mode, $backup_repos_path, $archive['archive'], $password);
            }
        }
        return true;
    }

    protected static function getAllArchives($backup_dir, $backup_mode, $password, $prefix_list = null) {
        if (is_null($prefix_list)) {
            global $app;
            $app->log("prefix_list is null - [backupdir = $backup_dir, backupmode = $backup_mode ]", LOGLEVEL_WARN);
        }
        $d = dir($backup_dir);
        $archives = [];
        /**
         * $archives[] = [
         *      'repos'      => string,
         *      'archive'    => string,
         *      'created_at' => int,
         * ];
         */
        while (false !== ($entry = $d->read())) {
            if ('.' === $entry || '..' === $entry) {
                continue;
            }
            switch ($backup_mode) {
                case 'borg':
                    $repos_path = $backup_dir . '/' . $entry;
                    if (is_dir($repos_path) && strncmp('borg_', $entry, 5) === 0) {
                        $repos_archives = self::getReposArchives($backup_mode, $repos_path, $password, 'json');
                        if(is_array($repos_archives)) {
                            $archivesJson = json_decode(implode("", $repos_archives), TRUE);
                            foreach ($archivesJson['archives'] as $archive) {
                                if (is_null($prefix_list)) { //fallback if no prefix_list
                                    $archives[] = [
                                        'repos' => $entry,
                                        'archive' => $archive['name'],
                                        'created_at' => strtotime($archive['time']),
                                    ];
                                } else {
                                    foreach ($prefix_list as $prefix) {
                                        if (substr($archive['name'], 0, strlen($prefix)) == $prefix) { //filter backup list of all if no prefix_list
                                            $archives[] = [
                                                'repos' => $entry,
                                                'archive' => $archive['name'],
                                                'created_at' => strtotime($archive['time']),
                                            ];
                                        }
                                    }
                                }
                            }
                        }
                    }
                    break;
            }
        }
        return $archives;
    }

    protected static function deleteArchive($backup_mode, $backup_repos_path, $backup_archive, $password)
    {
        global $app;
        $app->log("Delete Archive - repos = " . $backup_repos_path . ", archive = " . $backup_archive, LOGLEVEL_DEBUG);
        switch ($backup_mode) {
            case 'borg':
                $app->system->exec_safe('borg delete ?', $backup_repos_path . '::' . $backup_archive);
                $success = $app->system->last_exec_retcode() == 0;
                //* free the space of the deleted archive (borg 1.2 and newer; older versions have no compact and free it on delete)
                if ($success) {
                    $app->system->exec_safe('borg compact ? 2>/dev/null', $backup_repos_path);
                }
                return $success;
            default:
                $app->log("Unknown repos type " . $backup_mode, LOGLEVEL_ERROR);
        }
        return FALSE;
    }

    /**
     * Garbage collection: deletes records from database about files that do not exist and cleans up backup download directories.
     * The backup directory must be mounted before calling this method.
     * @param int $server_id
     * @param string|null $backup_type if defined then process only backups of this type
     * @param string|null $domain_id if defined then process only backups that belong to this domain
     * @author Ramil Valitov <ramilvalitov@gmail.com>
     * @see backup_plugin::mount_backup_dir()
     */
    protected static function backups_garbage_collection($server_id, $backup_type = null, $domain_id = null)
    {
        global $app;

        //First check that all records in database have related files and delete records without files on disk
        $args_sql = array();
        $args_sql_domains = array();
        $server_config = $app->getconf->get_server_config($server_id, 'server');
        $backup_dir = trim($server_config['backup_dir']);
        $sql = "SELECT * FROM web_backup WHERE server_id = ? AND backup_mode != 'borg'";
        $sql_domains = "SELECT domain_id,document_root,system_user,system_group,backup_interval FROM web_domain WHERE server_id = ? AND (type = 'vhost' OR type = 'vhostsubdomain' OR type = 'vhostalias')";
        array_push($args_sql, $server_id);
        array_push($args_sql_domains, $server_id);
        if (!empty($backup_type)) {
            $sql .= " AND backup_type = ?";
            array_push($args_sql, $backup_type);
        }
        if (!empty($domain_id)) {
            $sql .= " AND parent_domain_id = ?";
            $sql_domains .= " AND domain_id = ?";
            array_push($args_sql, $domain_id);
            array_push($args_sql_domains, $domain_id);
        }

        $db_list = array($app->db);
        if ($app->running_on_slaveserver())
            array_push($db_list, $app->dbmaster);

        // Cleanup web_backup entries for non-existent backup files
        foreach ($db_list as $db) {
            $backups = $db->queryAllRecords($sql, true, $args_sql);
            foreach ($backups as $backup) {
                $backup_file = $backup_dir . '/web' . $backup['parent_domain_id'] . '/' . $backup['filename'];
                if (!is_file($backup_file)) {
                    $app->log('Backup file ' . $backup_file . ' does not exist on disk, deleting this entry from database', LOGLEVEL_DEBUG);
                    $db->query("DELETE FROM web_backup WHERE backup_id = ?", $backup['backup_id']);
                }
            }
        }

        // This cleanup only runs on web servers
        $domains = $app->db->queryAllRecords($sql_domains, true, $args_sql_domains);
        foreach ($domains as $rec) {
            $domain_id = $rec['domain_id'];
            $domain_backup_dir = $backup_dir . '/web' . $domain_id;
            $web_path = $rec['document_root'];
            $backup_download_dir = $web_path . '/backup';

            // Remove backupdir symlink and create as directory instead
            if (is_link($backup_download_dir) || !is_dir($backup_download_dir)) {
                $app->system->web_folder_protection($web_path, false);

                if (is_link($backup_download_dir)) {
                    unlink($backup_download_dir);
                }
                if (!is_dir($backup_download_dir)) {
                    mkdir($backup_download_dir);
                    chown($backup_download_dir, $rec['system_user']);
                    chgrp($backup_download_dir, $rec['system_group']);
                }

                $app->system->web_folder_protection($web_path, true);
            }

            // delete old files from backup download dir (/var/www/example.com/backup)
            if (is_dir($backup_download_dir)) {
                $dir_handle = dir($backup_download_dir);
                $now = time();
                while (false !== ($entry = $dir_handle->read())) {
                    $full_filename = $backup_download_dir . '/' . $entry;
                    if ($entry != '.' && $entry != '..' && is_file($full_filename) && ! is_link($full_filename)) {
                        // delete files older than 3 days
                        if ($now - filemtime($full_filename) >= 60 * 60 * 24 * 3) {
                            $app->log('Backup file ' . $full_filename . ' is too old, deleting this file from disk', LOGLEVEL_DEBUG);
                            @unlink($full_filename);
                        }
                    }
                }
                $dir_handle->close();
            }
        }
    }

    protected static function getReposFolder($backup_mode, $backup_type, $postfix = '')
    {
        switch ($backup_mode) {
            case 'borg':
                return 'borg_' . $backup_type . $postfix;
        }
        return null;
    }

    /**
     * Gets list of files in directory
     * @param string $directory
     * @param string[]|null $prefix_list filter files that have one of the prefixes. Use null for default filtering.
     * @param string[]|null $endings_list filter files that have one of the endings. Use null for default filtering.
     * @return string[]
     * @author Ramil Valitov <ramilvalitov@gmail.com>
     */
    protected static function get_files($directory, $prefix_list = null, $endings_list = null)
    {
        $default_prefix_list = array(
            'web',
            'manual-web',
            'db_',
            'manual-db_',
        );
        $default_endings_list = array(
            '.gz',
            '.7z',
            '.rar',
            '.zip',
            '.xz',
            '.bz2',
        );
        if (is_null($prefix_list))
            $prefix_list = $default_prefix_list;
        if (is_null($endings_list))
            $endings_list = $default_endings_list;

       if (!is_dir($directory)) {
               return array();
       }

        $dir_handle = dir($directory);
        $files = array();
        while (false !== ($entry = $dir_handle->read())) {
            $full_filename = $directory . '/' . $entry;
            if ($entry != '.' && $entry != '..' && is_file($full_filename)) {
                if (!empty($prefix_list)) {
                    $add = false;
                    foreach ($prefix_list as $prefix) {
                        if (substr($entry, 0, strlen($prefix)) == $prefix) {
                            $add = true;
                            break;
                        }
                    }
                } else
                    $add = true;
                if ($add && !empty($endings_list)) {
                    $add = false;
                    foreach ($endings_list as $ending) {
                        if (substr($entry, -strlen($ending)) == $ending) {
                            $add = true;
                            break;
                        }
                    }
                }
                if ($add)
                    array_push($files, $entry);
            }
        }
        $dir_handle->close();

        return $files;
    }

    /**
     * Gets list of directories in directory
     * @param string $directory
     * @param string[]|null $prefix_list filter files that have one of the prefixes. Use null for default filtering.
     * @return string[]
     * @author Ramil Valitov <ramilvalitov@gmail.com>
     */
    protected static function get_dirs($directory, $prefix_list = null, $endings_list = null)
    {
        $default_prefix_list = array(
            'borg',
        );
        if (is_null($prefix_list))
            $prefix_list = $default_prefix_list;

        if (!is_dir($directory)) {
            return array();
        }

        $dir_handle = dir($directory);
        $dirs = array();
        while (false !== ($entry = $dir_handle->read())) {
            $full_dirname = $directory . '/' . $entry;
            if ($entry != '.' && $entry != '..' && is_dir($full_dirname)) {
                if (!empty($prefix_list)) {
                    $add = false;
                    foreach ($prefix_list as $prefix) {
                        if (substr($entry, 0, strlen($prefix)) == $prefix) {
                            $add = true;
                            break;
                        }
                    }
                } else
                    $add = true;
                if ($add)
                    array_push($dirs, $entry);
            }
        }
        $dir_handle->close();

        return $dirs;
    }
    /**
     * Generates excludes list for compressors
     * @param string[] $backup_excludes
     * @param string $arg
     * @param string $pre
     * @param string $post
     * @return string
     * @author Ramil Valitov <ramilvalitov@gmail.com>
     */
    protected static function generateExcludeList($backup_excludes, $arg, $pre='', $post='')
    {
        $excludes = "";
        foreach ($backup_excludes as $ex) {
            # pass through escapeshellarg if not already done
            if ( preg_match( "/^'.+'$/", $ex ) ) {
                $excludes .= "{$arg}{$pre}{$ex}{$post} ";
            } else {
                $excludes .= "{$arg}" . escapeshellarg("{$pre}{$ex}{$post}") . " ";
            }
        }

        return trim( $excludes );
    }

    /**
     * Runs a web compression routine
     * @param string $format
     * @param string[] $backup_excludes
     * @param string $backup_mode
     * @param string $web_path
     * @param string $web_backup_dir
     * @param string $web_backup_file
     * @param string $web_user
     * @param string $web_group
     * @param string $http_server_user
     * @param string $backup_tmp
     * @param string|null $password
     * @return bool true if success
     * @author Ramil Valitov <ramilvalitov@gmail.com>
     */
    protected static function runWebCompression($format, $backup_excludes, $backup_mode, $web_path, $web_backup_dir, $web_backup_file, $web_user, $web_group, $http_server_user, $backup_tmp, $password)
    {
        global $app;

        $excludes = self::generateExcludeList($backup_excludes, '--exclude=');
        $tar_dir = 'tar pcf - ' . $excludes . ' --directory ? .';

        $app->log('Performing web files backup of ' . $web_path . ' in format ' . $format . ', mode ' . $backup_mode, LOGLEVEL_DEBUG);
        switch ($format) {
            case 'tar_gzip':
                if ($app->system->is_installed('pigz')) {
                    //use pigz
                    $app->system->exec_safe_pipefail($tar_dir . ' | pigz > ?', $web_path, $web_backup_dir . '/' . $web_backup_file);
                    $exit_code = $app->system->last_exec_retcode();
                    // tar can return 1 and still create valid backups
                    return ($exit_code == 0 || $exit_code == 1);
                } else {
                    //use gzip
                    $app->system->exec_safe('tar pczf ? ' . $excludes . ' --directory ? .', $web_backup_dir . '/' . $web_backup_file, $web_path);
                    $exit_code = $app->system->last_exec_retcode();
                    // tar can return 1 and still create valid backups
                    return ($exit_code == 0 || $exit_code == 1);
                }
            case 'zip':
            case 'zip_bzip2':
                $zip_options = ($format === 'zip_bzip2') ? ' -Z bzip2 ' : '';
                if (!empty($password)) {
                    $zip_options .= ' --password ' . self::getShellPassword($password);
                }
                $excludes = self::generateExcludeList($backup_excludes, '-x ');
                $excludes .= " " . self::generateExcludeList($backup_excludes, '-x ', '', '/*');
                //Use cd to have a correct directory structure inside the archive, zip  current directory "." to include hidden (dot) files
                $app->system->exec_safe('cd ? && zip ' . $zip_options . ' -b ? --symlinks -r ? . ' . $excludes, $web_path, $backup_tmp, $web_backup_dir . '/' . $web_backup_file);
                $exit_code = $app->system->last_exec_retcode();
                // zip can return 12(due to harmless warnings) and still create valid backups
                return ($exit_code == 0 || $exit_code == 12);
            case 'tar_bzip2':
                $app->system->exec_safe('tar pcjf ? ' . $excludes . ' --directory ? .', $web_backup_dir . '/' . $web_backup_file, $web_path);
                $exit_code = $app->system->last_exec_retcode();
                // tar can return 1 and still create valid backups
                return ($exit_code == 0 || $exit_code == 1);
            case 'tar_xz':
                $app->system->exec_safe('tar pcJf ? ' . $excludes . ' --directory ? .', $web_backup_dir . '/' . $web_backup_file, $web_path);
                $exit_code = $app->system->last_exec_retcode();
                // tar can return 1 and still create valid backups
                return ($exit_code == 0 || $exit_code == 1);
            case 'rar':
                //Recurse subfolders
                $options = self::getRarOptions($backup_tmp,$password) . ' -r';
                $excludes = self::generateExcludeList($backup_excludes, '-x');
                $zip_command = 'rar a ' . $options . ' '.$excludes.' ?';
                $app->system->exec_safe('cd ? && ' . $zip_command . ' .', $web_path, $web_backup_dir . '/' . $web_backup_file);
                $exit_code = $app->system->last_exec_retcode();
                return ($exit_code == 0 || $exit_code == 1);
        }
        if (strpos($format, "tar_7z_") === 0) {
            $options = self::get7zCompressOptions($format, $password);
            $zip_command = '7z a ' . $options . ' -si ?';
            $app->system->exec_safe_pipefail($tar_dir . ' | ' . $zip_command, $web_path, $web_backup_dir . '/' . $web_backup_file);
            $exit_code = $app->system->last_exec_retcode();
            // tar can return 1 and still create valid backups
            return ($exit_code == 0 || $exit_code == 1);
        }
        return false;
    }

    /**
     * Runs a database compression routine
     * @param string $format
     * @param string $db_backup_dir
     * @param string $db_backup_file
     * @param string $compressed_backup_file
     * @param string $backup_tmp
     * @param string|null $password
     * @return bool true if success
     * @author Ramil Valitov <ramilvalitov@gmail.com>
     */
    protected static function runDatabaseCompression($format, $db_backup_dir, $db_backup_file, $compressed_backup_file, $backup_tmp, $password)
    {
        global $app;

        $app->log('Performing database backup to file ' . $compressed_backup_file . ' in format ' . $format, LOGLEVEL_DEBUG);
        switch ($format) {
            case 'gzip':
                if ($app->system->is_installed('pigz')) {
                    //use pigz
                    $zip_cmd = 'pigz';
                } else {
                    //use gzip
                    $zip_cmd = 'gzip';
                }
                $app->system->exec_safe($zip_cmd . " -c ? > ?", $db_backup_dir . '/' . $db_backup_file, $db_backup_dir . '/' . $compressed_backup_file);
                $exit_code = $app->system->last_exec_retcode();
                return $exit_code == 0;
            case 'zip':
            case 'zip_bzip2':
                $zip_options = ($format === 'zip_bzip2') ? ' -Z bzip2 ' : '';
                if (!empty($password)) {
                    $zip_options .= ' --password ' . self::getShellPassword($password);
                }
                $app->system->exec_safe('zip ' . $zip_options . ' -j -b ? ? ?', $backup_tmp, $db_backup_dir . '/' . $compressed_backup_file, $db_backup_dir . '/' . $db_backup_file);
                $exit_code = $app->system->last_exec_retcode();
                // zip can return 12(due to harmless warnings) and still create valid backups
                return ($exit_code == 0 || $exit_code == 12);
            case 'bzip2':
                $app->system->exec_safe("bzip2 -q -c ? > ?", $db_backup_dir . '/' . $db_backup_file, $db_backup_dir . '/' . $compressed_backup_file);
                $exit_code = $app->system->last_exec_retcode();
                return $exit_code == 0;
            case 'xz':
                $app->system->exec_safe("xz -q -q -c ? > ?", $db_backup_dir . '/' . $db_backup_file, $db_backup_dir . '/' . $compressed_backup_file);
                $exit_code = $app->system->last_exec_retcode();
                return $exit_code == 0;
            case 'rar':
                $options = self::getRarOptions($backup_tmp, $password);
                $zip_command = 'rar a ' . $options . ' ? ?';
                $app->system->exec_safe($zip_command, $db_backup_dir . '/' . $compressed_backup_file, $db_backup_dir . '/' . $db_backup_file);
                $exit_code = $app->system->last_exec_retcode();
                return ($exit_code == 0 || $exit_code == 1);
        }
        if (strpos($format, "7z_") === 0) {
            $options = self::get7zCompressOptions($format, $password);
            $zip_command = '7z a ' . $options . ' ? ?';
            $app->system->exec_safe($zip_command, $db_backup_dir . '/' . $compressed_backup_file, $db_backup_dir . '/' . $db_backup_file);
            $exit_code = $app->system->last_exec_retcode();
            return $exit_code == 0;
        }
        return false;
    }

    /**
     * Mounts the backup directory if required
     * @param int $server_id
     * @return bool true if success
     * @author Ramil Valitov <ramilvalitov@gmail.com>
     * @see backup_plugin::unmount_backup_dir()
     */
    public static function mount_backup_dir($server_id)
    {
        global $app;

        $server_config = $app->getconf->get_server_config($server_id, 'server');
        if ($server_config['backup_dir_is_mount'] == 'y')
            return $app->system->mount_backup_dir($server_config['backup_dir']);
        return true;
    }

    /**
     * Unmounts the backup directory if required
     * @param int $server_id
     * @return bool true if success
     * @author Ramil Valitov <ramilvalitov@gmail.com>
     * @see backup_plugin::mount_backup_dir()
     */
    public static function unmount_backup_dir($server_id)
    {
        global $app;

        $server_config = $app->getconf->get_server_config($server_id, 'server');
        if ($server_config['backup_dir_is_mount'] == 'y')
            return $app->system->umount_backup_dir($server_config['backup_dir']);
        return true;
    }

    /**
     * Get the mysqldump option that controls how a database is locked while it is dumped.
     *
     * mysqldump locks all tables of a database for the whole duration of the dump by default,
     * so the website that uses the database is blocked until the dump has finished. The option
     * --single-transaction dumps the database inside a transaction and does not lock it, but it
     * only produces a consistent dump for transactional storage engines like InnoDB.
     *
     * @param string $mode value of the backup_mysqldump_single_transaction server setting.
     *                     'auto' uses --single-transaction if every table of the database uses a
     *                     transactional storage engine, 'y' always uses it, 'n' never uses it.
     * @param string $mysql_option_file option file with the connection data, see system::create_mysql_option_file()
     * @param string $db_name name of the database that is dumped
     * @return string the mysqldump option to add to the command, or an empty string
     */
    protected static function getMysqldumpTransactionOption($mode, $mysql_option_file, $db_name)
    {
        global $app;

        if ($mode == 'n' || $mode == '')
            return '';

        if ($mode == 'y')
            return '--single-transaction';

        //* Automatic mode: a dump that is made without table locks is only consistent if every
        //* table of the database uses a transactional storage engine.
        $sql = "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_type = 'BASE TABLE' AND engine IS NOT NULL AND engine NOT IN ('InnoDB', 'NDB', 'NDBCLUSTER', 'ROCKSDB')";
        $count = $app->system->exec_safe('mysql --defaults-extra-file=? -N -B -e ? ?', $mysql_option_file, $sql, $db_name);
        if ($app->system->last_exec_retcode() != 0) {
            $app->log('Could not read the storage engines of database ' . $db_name . ', dumping it with table locks.', LOGLEVEL_WARN);
            return '';
        }

        if (intval($count) > 0) {
            $app->log('Database ' . $db_name . ' contains tables with a non transactional storage engine, dumping it with table locks.', LOGLEVEL_DEBUG);
            return '';
        }

        return '--single-transaction';
    }

    /**
     * Makes backup of database.
     * The backup directory must be mounted before calling this method.
     * This method is for private use only, don't call this method unless you know what you're doing.
     * @param array $web_domain
     * @param string $backup_job type of backup job: manual or auto
     * @param array|null $intervals if defined then back up only the active databases with one of these backup intervals
     * @return bool true if success
     * @author Ramil Valitov <ramilvalitov@gmail.com>
     * @author Jorge Muñoz <elgeorge2k@gmail.com>
     * @see backup_plugin::run_backup() recommeneded to use if you need to make backups
     */
    protected static function make_database_backup($web_domain, $backup_job, $intervals = null)
    {
        global $app;

        $server_id = intval($web_domain['server_id']);
        $domain_id = intval($web_domain['domain_id']);
        $server_config = $app->getconf->get_server_config($server_id, 'server');
        $backup_mode = $server_config['backup_mode'];
        $backup_dir = trim($server_config['backup_dir']);
        $backup_tmp = trim($server_config['backup_tmp']);
        $db_backup_dir = $backup_dir . '/web' . $domain_id;
        $success = false;

        if (empty($backup_job))
            $backup_job = "auto";

        $sql = "SELECT * FROM web_database WHERE type = 'mysql' AND server_id = ? AND parent_domain_id = ?";
        $args = array($server_id, $domain_id);
        if (is_array($intervals)) {
            $sql .= " AND active = 'y' AND backup_interval IN (" . implode(',', array_fill(0, count($intervals), '?')) . ")";
            $args = array_merge($args, $intervals);
        }
        $records = $app->dbmaster->queryAllRecords($sql, true, $args);
        if (empty($records)){
            $app->log('Skipping database backup for domain ' . $web_domain['domain_id'] . ', because no related databases found.', LOGLEVEL_DEBUG);
            return true;
        }

        self::prepare_backup_dir($server_id, $web_domain);

        include '/usr/local/ispconfig/server/lib/mysql_clientdb.conf';
        /** @var string $clientdb_host */
        /** @var string $clientdb_user */
        /** @var string $clientdb_password */
        $mysql_option_file = $app->system->create_mysql_option_file($clientdb_host, $clientdb_user, $clientdb_password);

        //* Check mysqldump capabilities
        exec('mysqldump --help', $tmp);
        $mysqldump_routines = (strpos(implode($tmp), '--routines') !== false) ? '--routines' : '';
        unset($tmp);

        $single_transaction_mode = isset($server_config['backup_mysqldump_single_transaction']) ? $server_config['backup_mysqldump_single_transaction'] : 'auto';

        foreach ($records as $rec) {
            $mysqldump_transaction = self::getMysqldumpTransactionOption($single_transaction_mode, $mysql_option_file, $rec['database_name']);

            if (self::backupModeIsRepos($backup_mode)) {
                //@todo get $password from server config
                $repos_password = '';
                //@todo get compression from server config
                $compression = 'zlib';
                $db_name = $rec['database_name'];
                $db_repos_folder = self::getBackupReposFolder($backup_mode, 'mysql') . '_' . $db_name;
                $backup_repos_path = $db_backup_dir . '/' . $db_repos_folder;
                $backup_format_db = '';
                if (self::prepareRepos($backup_mode, $backup_repos_path, $repos_password)) {
                    $db_backup_archive = ($backup_job == 'manual' ? 'manual-' : '') . 'db_' . $db_name . '_' . date('Y-m-d_H-i');
                    $full_archive_path = $backup_repos_path . '::' . $db_backup_archive;
                    $dump_command = "mysqldump --defaults-extra-file=? -c --add-drop-table --create-options --quick --max_allowed_packet=512M " . $mysqldump_transaction . " " . $mysqldump_routines . " ?";
                    switch ($backup_mode) {
                        case 'borg':
                            $borg_cmd = self::getBorgCommand('borg create', $repos_password);
                            $borg_options = self::getBorgCreateOptions($compression);
                            $command = $dump_command . ' | ' . $borg_cmd . ' ' . $borg_options . ' ? -';
                            $app->system->exec_safe_pipefail($command,
                                $mysql_option_file, $db_name, #mysqldump command part
                                $full_archive_path #borg command part
                            );
                            $exit_code = $app->system->last_exec_retcode();
                            break;
                    }
                    if ($exit_code == 0) {
                        $archive_size = self::getReposArchiveSize($backup_mode, $backup_repos_path, $db_backup_archive, $repos_password);
                        if ($archive_size !== false) {
                            //* Insert web backup record in database
                            $sql = "INSERT INTO web_backup (server_id, parent_domain_id, backup_type, backup_mode, backup_format, tstamp, filename, filesize, backup_password) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
                            //* password is for `Encrypted` column informative purposes, on download password is obtained from web_domain settings
                            $password = $repos_password ? '*secret*' : '';
                            $app->db->query($sql, $server_id, $domain_id, 'mysql', $backup_mode, $backup_format_db, time(), $db_backup_archive, $archive_size, $password);
                            if ($app->running_on_slaveserver())
                                $app->dbmaster->query($sql, $server_id, $domain_id, 'mysql', $backup_mode, $backup_format_db, time(), $db_backup_archive, $archive_size, $password);
                            $success = true;
                        } else {
                            $app->log('Failed to obtain backup size of ' . $full_archive_path . ' for database ' . $rec['database_name'], LOGLEVEL_ERROR);
                            if ($mysql_option_file) unlink($mysql_option_file);
                            return false;
                        }
                    } else {
                        //* remove only the new, incomplete archive, the older archives of the repository stay
                        self::deleteArchive($backup_mode, $backup_repos_path, $db_backup_archive, $repos_password);
                        $app->log('Failed to make backup of database ' . $rec['database_name'] . ' into ' . $full_archive_path . ', exit code ' . $exit_code, LOGLEVEL_ERROR);
                    }
                } else {
                    $app->log('Failed to initialize repository for database ' . $rec['database_name'] . ', folder ' . $backup_repos_path . ', backup mode ' . $backup_mode . '.', LOGLEVEL_ERROR);
                }
            } else {
                $password = ($web_domain['backup_encrypt'] == 'y') ? trim($web_domain['backup_password']) : '';
                $backup_format_db = $web_domain['backup_format_db'];
                if (empty($backup_format_db)) {
                    $backup_format_db = 'gzip';
                }
                $backup_extension_db = self::getBackupDbExtension($backup_format_db);

                if (!empty($backup_extension_db)) {
                    //* Do the mysql database backup with mysqldump
                    $db_name = $rec['database_name'];
                    $db_file_prefix = 'db_' . $db_name . '_' . date('Y-m-d_H-i');
                    $db_backup_file = $db_file_prefix . '.sql';
                    $db_compressed_file = ($backup_job == 'manual' ? 'manual-' : '') . $db_file_prefix . $backup_extension_db;
                    $command = "mysqldump --defaults-extra-file=? -c --add-drop-table --create-options --quick --max_allowed_packet=512M " . $mysqldump_transaction . " " . $mysqldump_routines . " --result-file=? ?";
                    $app->system->exec_safe($command, $mysql_option_file, $db_backup_dir . '/' . $db_backup_file, $db_name);
                    $exit_code = $app->system->last_exec_retcode();

                    //* Compress the backup
                    if ($exit_code == 0) {
                        $exit_code = self::runDatabaseCompression($backup_format_db, $db_backup_dir, $db_backup_file, $db_compressed_file, $backup_tmp, $password) ? 0 : 1;
                        if ($exit_code !== 0)
                            $app->log('Failed to make backup of database ' . $rec['database_name'], LOGLEVEL_ERROR);
                    } else {
                        $app->log('Failed to make backup of database ' . $rec['database_name'] . ', because mysqldump failed', LOGLEVEL_ERROR);
                    }

                    if ($exit_code == 0) {
                        if (is_file($db_backup_dir . '/' . $db_compressed_file)) {
                            chmod($db_backup_dir . '/' . $db_compressed_file, 0750);
                            chown($db_backup_dir . '/' . $db_compressed_file, fileowner($db_backup_dir));
                            chgrp($db_backup_dir . '/' . $db_compressed_file, filegroup($db_backup_dir));

                            //* Insert web backup record in database
                            $file_size = filesize($db_backup_dir . '/' . $db_compressed_file);
                            $sql = "INSERT INTO web_backup (server_id, parent_domain_id, backup_type, backup_mode, backup_format, tstamp, filename, filesize, backup_password) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
                            //Making compatible with previous versions of ISPConfig:
                            $sql_mode = ($backup_format_db == 'gzip') ? 'sqlgz' : ('sql' . $backup_format_db);
                            $app->db->query($sql, $server_id, $domain_id, 'mysql', $sql_mode, $backup_format_db, time(), $db_compressed_file, $file_size, $password);
                            if ($app->running_on_slaveserver())
                                $app->dbmaster->query($sql, $server_id, $domain_id, 'mysql', $sql_mode, $backup_format_db, time(), $db_compressed_file, $file_size, $password);
                            $success = true;
                        }
                    } else {
                        if (is_file($db_backup_dir . '/' . $db_compressed_file)) unlink($db_backup_dir . '/' . $db_compressed_file);
                    }
                    //* Remove the uncompressed file
                    if (is_file($db_backup_dir . '/' . $db_backup_file)) unlink($db_backup_dir . '/' . $db_backup_file);
                }  else {
                    $app->log('Failed to process mysql backup format ' . $backup_format_db . ' for database ' . $rec['database_name'], LOGLEVEL_ERROR);
                }
            }
            //* Remove old backups
            self::backups_garbage_collection($server_id, 'mysql', $domain_id);
            $prefix_list = array(
                        "db_{$db_name}_",
                        "manual-db_{$db_name}_",
                    );
            self::clearBackups($server_id, $domain_id, intval($rec['backup_copies']), $db_backup_dir, $prefix_list);
        }

        if ($mysql_option_file) unlink($mysql_option_file);
        unset($clientdb_host);
        unset($clientdb_user);
        unset($clientdb_password);

        return $success;
    }

    /**
     * Makes backup of web files.
     * The backup directory must be mounted before calling this method.
     * This method is for private use only, don't call this method unless you know what you're doing
     * @param array $web_domain info about domain to backup, SQL record of table 'web_domain'
     * @param string $backup_job type of backup job: manual or auto
     * @return bool true if success
     * @author Ramil Valitov <ramilvalitov@gmail.com>
     * @author Jorge Muñoz <elgeorge2k@gmail.com>
     * @see backup_plugin::mount_backup_dir()
     * @see backup_plugin::run_backup() recommeneded to use if you need to make backups
     */
    protected static function make_web_backup($web_domain, $backup_job)
    {
        global $app;

        $server_id = intval($web_domain['server_id']);
        $domain_id = intval($web_domain['domain_id']);
        $server_config = $app->getconf->get_server_config($server_id, 'server');
        $global_config = $app->getconf->get_global_config('sites');
        $backup_dir = trim($server_config['backup_dir']);
        $backup_mode = $server_config['backup_mode'];
        $backup_tmp = trim($server_config['backup_tmp']);
        if (empty($backup_mode))
            $backup_mode = 'userzip';

        $web_config = $app->getconf->get_server_config($server_id, 'web');
        $http_server_user = $web_config['user'];

        if (empty($backup_dir)) {
            $app->log('Failed to make backup of web files for domain id ' . $domain_id . ' on server id ' . $server_id . ', because backup directory is not defined', LOGLEVEL_ERROR);
            return false;
        }
        if (empty($backup_job))
            $backup_job = "auto";

        $backup_format_web = $web_domain['backup_format_web'];
        //Check if we're working with data saved in old version of ISPConfig
        if (empty($backup_format_web)) {
            $backup_format_web = 'default';
        }
        if ($backup_format_web == 'default') {
            $backup_format_web = self::getDefaultBackupFormat($backup_mode, 'web');
        }

        //* Block zip/rar formats for rootgz mode - they don't preserve ownership and can't be restored properly
        if ($backup_mode == 'rootgz' && in_array($backup_format_web, array('zip', 'zip_bzip2', 'rar'))) {
            $app->log('Backup format ' . $backup_format_web . ' is not supported for rootgz mode (does not preserve file ownership). Falling back to tar_gzip.', LOGLEVEL_WARN);
            $backup_format_web = 'tar_gzip';
        }

        $password = ($web_domain['backup_encrypt'] == 'y') ? trim($web_domain['backup_password']) : '';
        $backup_extension_web = self::getBackupWebExtension($backup_format_web);
        if (empty($backup_extension_web)) {
            $app->log('Failed to make backup of web files, because of unknown backup format ' . $backup_format_web . ' for website ' . $web_domain['domain'], LOGLEVEL_ERROR);
            return false;
        }

        $web_path = $web_domain['document_root'];
        $web_user = $web_domain['system_user'];
        $web_group = $web_domain['system_group'];
        $web_id = $web_domain['domain_id'];

        self::prepare_backup_dir($server_id, $web_domain);
        $web_backup_dir = $backup_dir . '/web' . $web_id;

        # default exclusions
        $backup_excludes = array(
            './backup*',
            './bin', './dev', './etc', './lib', './lib32', './lib64', './opt', './sys', './usr', './var', './proc', './run', './tmp',
        );

        $b_excludes = explode(',', trim($web_domain['backup_excludes']));
        if (is_array($b_excludes) && !empty($b_excludes)) {
            foreach ($b_excludes as $b_exclude) {
                $b_exclude = trim($b_exclude);
                if ($b_exclude != '') {
                    array_push($backup_excludes, escapeshellarg($b_exclude));
                }
            }
        }
        if (self::backupModeIsRepos($backup_mode)) {
            $backup_format_web = '';
            $web_backup_archive = ($backup_job == 'manual' ? 'manual-' : '') . 'web' . $web_id . '_' . date('Y-m-d_H-i');
            $backup_repos_folder = self::getBackupReposFolder($backup_mode, 'web');

            $backup_repos_path = $web_backup_dir . '/' . $backup_repos_folder;
            $full_archive_path = $backup_repos_path . '::' . $web_backup_archive;
            /**
             * @todo the internal borg password can't be the backup instance $password because the repos shares all backups
             * in a period of time. Instead we'll set the backup password on backup file download.
             */
            $repos_password = '';
            //@todo get this from the server config perhaps
            $compression = 'zlib';

            if ( ! self::prepareRepos($backup_mode, $backup_repos_path, $repos_password)) {
                $app->log('Backup of web files for domain ' . $web_domain['domain'] . ' using path ' . $backup_repos_path . ' failed. Unable to prepare repository for ' . $backup_mode, LOGLEVEL_ERROR);
                return FALSE;
            }
            #we wont use tar to be able to speed up things and extract specific files easily
            #$find_user_files = 'cd ? && find . -group ? -or -user ? -print 2> /dev/null';
            $excludes = backup::generateExcludeList($backup_excludes, '--exclude ');
            $success = false;

            $app->log('Performing web files backup of ' . $web_path . ', mode ' . $backup_mode, LOGLEVEL_DEBUG);
            switch ($backup_mode) {
                case 'borg':
                    $command = self::getBorgCommand('borg create', $repos_password);
                    $command_opts = self::getBorgCreateOptions($compression);

                    $app->system->exec_safe(
                        'cd ? && ' . $command . ' ' . $command_opts . ' ' . $excludes . ' ? .',
                        $web_path, $backup_repos_path . '::' . $web_backup_archive
                    );
                    // Exit code 1 means a file changed during backup, not ideal but not a failure either.
                    if ($app->system->last_exec_retcode() == 1) {
                        $app->log('Backup of web files for domain ' . $web_domain['domain'] . ' using path ' . $web_path . ' mentined file changed while we backed it up.', LOGLEVEL_DEBUG);
                    }
                    $success = ($app->system->last_exec_retcode() == 0 || $app->system->last_exec_retcode() == 1)?true:false;
            }

            if ($success) {
                $backup_username = ($global_config['backups_include_into_web_quota'] == 'y') ? $web_user : 'root';
                $backup_group = ($global_config['backups_include_into_web_quota'] == 'y') ? $web_group : 'root';

                //Insert web backup record in database
                $archive_size = self::getReposArchiveSize($backup_mode, $backup_repos_path, $web_backup_archive, $repos_password);
                $password = $repos_password ? '*secret*' : '';
                $sql = "INSERT INTO web_backup (server_id, parent_domain_id, backup_type, backup_mode, backup_format, tstamp, filename, filesize, backup_password) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
                $backup_time = time();
                $app->db->query($sql, $server_id, $web_id, 'web', $backup_mode, $backup_format_web, $backup_time, $web_backup_archive, $archive_size, $password);
                if ($app->running_on_slaveserver())
                    $app->dbmaster->query($sql, $server_id, $web_id, 'web', $backup_mode, $backup_format_web, $backup_time, $web_backup_archive, $archive_size, $password);
                unset($archive_size);
                $app->log('Backup of web files for domain ' . $web_domain['domain'] . ' completed successfully to archive ' . $full_archive_path, LOGLEVEL_DEBUG);
            } else {
                $app->log('Backup of web files for domain ' . $web_domain['domain'] . ' using path ' . $web_path . ' failed.', LOGLEVEL_ERROR);
            }
        } else {
            $web_backup_file = ($backup_job == 'manual' ? 'manual-' : '') . 'web' . $web_id . '_' . date('Y-m-d_H-i') . $backup_extension_web;
            $full_filename = $web_backup_dir . '/' . $web_backup_file;
            if (self::runWebCompression($backup_format_web, $backup_excludes, $backup_mode, $web_path, $web_backup_dir, $web_backup_file, $web_user, $web_group, $http_server_user, $backup_tmp, $password)) {
                if (is_file($full_filename)) {
                    $backup_username = ($global_config['backups_include_into_web_quota'] == 'y') ? $web_user : 'root';
                    $backup_group = ($global_config['backups_include_into_web_quota'] == 'y') ? $web_group : 'root';
                    chown($full_filename, $backup_username);
                    chgrp($full_filename, $backup_group);
                    chmod($full_filename, 0750);

                    //Insert web backup record in database
                    $file_size = filesize($full_filename);
                    $sql = "INSERT INTO web_backup (server_id, parent_domain_id, backup_type, backup_mode, backup_format, tstamp, filename, filesize, backup_password) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
                    $app->db->query($sql, $server_id, $web_id, 'web', $backup_mode, $backup_format_web, time(), $web_backup_file, $file_size, $password);
                    if ($app->running_on_slaveserver())
                        $app->dbmaster->query($sql, $server_id, $web_id, 'web', $backup_mode, $backup_format_web, time(), $web_backup_file, $file_size, $password);
                    unset($file_size);
                    $app->log('Backup of web files for domain ' . $web_domain['domain'] . ' completed successfully to file ' . $full_filename, LOGLEVEL_DEBUG);
                } else {
                    $app->log('Backup of web files for domain ' . $web_domain['domain'] . ' reported success, but the resulting file ' . $full_filename . ' not found.', LOGLEVEL_ERROR);
                }

            } else {
                if (is_file($full_filename))
                    unlink($full_filename);
                $app->log('Backup of web files for domain ' . $web_domain['domain'] . ' failed using path ' . $web_path . ' failed.', LOGLEVEL_ERROR);
            }
        }

        $prefix_list = array(
            "web{$web_id}_",
            "manual-web{$web_id}_",
        );
        self::clearBackups($server_id, $web_id, intval($web_domain['backup_copies']), $web_backup_dir, $prefix_list);
        return true;
    }

    protected static function getBackupReposFolder($backup_mode, $backup_type)
    {
        switch ($backup_mode) {
            case 'borg': return 'borg_' . $backup_type;
        }
        return null;
    }

    /**
     * Repositories and the backup folder of a website that are symlinks are not used.
     * @param string $repos_path Absolute path to repository.
     * @return bool
     */
    protected static function isLinkedRepos($repos_path)
    {
        global $app;
        if (is_link($repos_path) || is_link(dirname($repos_path))) {
            $app->log('Refuse to use the repository ' . $repos_path . ', it or its folder is a symlink', LOGLEVEL_WARN);
            return true;
        }
        return false;
    }

    /**
     * Prepares repository for backup. Initialization, etc.
     */
    protected static function prepareRepos($backup_mode, $repos_path, $password)
    {
        global $app;
        if (self::isLinkedRepos($repos_path)) {
            return false;
        }
        if (is_dir($repos_path)) {
            self::getReposArchives($backup_mode, $repos_path, $password);
            if ($app->system->last_exec_retcode() == 0) {
                return true;
            }
            if ($app->system->last_exec_retcode() == 2 && preg_match('/passphrase supplied in.*is incorrect/', $app->system->last_exec_out()[0])) {
                //Password was updated, so we rename folder and alert the event.
                $repos_stat = stat($repos_path);
                $mtime = $repos_stat['mtime'];
                $new_repo_path = $repos_path . '_' . date('Y-m-d_H-i', $mtime);
                rename($repos_path, $new_repo_name);
                $app->log('Backup of web files for domain ' . $web_domain['domain'] . ' are encrypted under a different password. Original repos was moved to ' . $new_repo_name, LOGLEVEL_WARN);
            } else {
                return false;
            }
        }
        switch ($backup_mode) {
            case 'borg':
                if ($password) {
                    $command = self::getBorgCommand('borg init', $password, true);
                    $app->system->exec_safe($command . ' --make-parent-dirs -e authenticated ?', $repos_path);
                } else {
                    $app->system->exec_safe('borg init --make-parent-dirs -e none ?', $repos_path);
                }
                return $app->system->last_exec_retcode() == 0;
        }
        return false;
    }

    /**
     * Obtains archive compressed size from specific repository.
     * @param string $backup_mode Server backup mode.
     * @param string $backup_repos_path Absolute path to repository.
     * @param string $backup_archive Name of the archive to obtain size from.
     * @param string $password Provide repository password or empty string if there is none.
     * @author Jorge Muñoz <elgeorge2k@gmail.com>
     */
    protected static function getReposArchiveSize($backup_mode, $backup_repos_path, $backup_archive, $password)
    {
        $info = self::getReposArchiveInfo($backup_mode, $backup_repos_path, $backup_archive, $password);
        if ($info) {
            return $info['compressed_size'];
        }
        return false;
    }
    /**
     * Obtains archive information for specific repository archive.
     * @param string $backup_mode Server backup mode.
     * @param string $backup_repos_path Absolute path to repository.
     * @param string $backup_archive Name of the archive to obtain size from.
     * @param string $password Provide repository password or empty string if there is none.
     * @return array Can contain one or more of the following keys:
     *      'created_at': int unixtime
     *      'created_by': string
     *      'comment': string
     *      'original_size': int
     *      'compressed_size': int
     *      'deduplicated_size': int
     *      'num_files': int
     *      'compression': string
     * @author Jorge Muñoz <elgeorge2k@gmail.com>
     */
    protected static function getReposArchiveInfo($backup_mode, $backup_repos_path, $backup_archive, $password)
    {
        global $app;
        $info = [];
        switch ($backup_mode) {
            case 'borg':
                $command = self::getBorgCommand('borg info', $password);
                $full_archive_path = $backup_repos_path . '::' . $backup_archive;
                $app->system->exec_safe($command . ' --json ?', $full_archive_path);
                if ($app->system->last_exec_retcode() != 0) {
                    $app->log('Command `borg info` failed for ' . $full_archive_path . '.', LOGLEVEL_ERROR);
                }
                $out = implode("", $app->system->last_exec_out());
                if ($out) {
                    $out = json_decode($out, true);
                }
                if (empty($out)) {
                    $app->log('No json result could be parsed from `borg info --json` command for repository ' . $full_archive_path . '.', LOGLEVEL_ERROR);
                    return false;
                }
                if (empty($out['archives'])) {
                    $app->log('No archive ' . $backup_archive . ' found for repository ' . $backup_repos_path . '.', LOGLEVEL_WARN);
                    return false;
                }
                $info['created_at'] = strtotime($out['archives'][0]['start']);
                $info['created_by'] = $out['archives'][0]['username'];
                $info['comment'] = $out['archives'][0]['comment'];
                $info['original_size'] = (int)$out['archives'][0]['stats']['original_size'];
                $info['compressed_size'] = (int)$out['archives'][0]['stats']['compressed_size'];
                $info['deduplicated_size'] = (int)$out['archives'][0]['stats']['deduplicated_size'];
                $info['num_files'] = (int)$out['archives'][0]['stats']['nfiles'];
                $prev_arg = null;
                foreach ($out['archives'][0]['command_line'] as $arg) {
                    if ($prev_arg == '-C' || $prev_arg == '--compression') {
                        $info['compression'] = $arg;
                        break;
                    }
                    $prev_arg = $arg;
                }
        }
        return $info;
    }

    /**
     * Creates and prepares a backup dir
     * @param int $server_id
     * @param array $domain_data
     * @author Ramil Valitov <ramilvalitov@gmail.com>
     */
    protected static function prepare_backup_dir($server_id, $domain_data)
    {
        global $app;

        $server_config = $app->getconf->get_server_config($server_id, 'server');
        $global_config = $app->getconf->get_global_config('sites');

        $backup_dir_permissions = 0750;

        $backup_dir = $server_config['backup_dir'];

        if (!is_dir($backup_dir)) {
            mkdir($backup_dir, $backup_dir_permissions, true);
        } else {
            chmod($backup_dir, $backup_dir_permissions);
        }

        $web_backup_dir = $backup_dir . '/web' . $domain_data['domain_id'];
        if (!is_dir($web_backup_dir))
            mkdir($web_backup_dir, 0750);
        chmod($web_backup_dir, 0750);

        $backup_username = 'root';
        $backup_group = 'root';

        //* root stays the owner when the website user or group does not exist on this server
        if ($global_config['backups_include_into_web_quota'] == 'y') {
            if ($app->system->is_user($domain_data['system_user'])) $backup_username = $domain_data['system_user'];
            if ($app->system->is_group($domain_data['system_group'])) $backup_group = $domain_data['system_group'];
        }
        chown($web_backup_dir, $backup_username);
        chgrp($web_backup_dir, $backup_group);
    }

    /**
     * Makes a backup of website files or database.
     * @param string|int $domain_id
     * @param string $type backup type: web or mysql
     * @param string $backup_job how the backup is initiated: manual or auto
     * @param bool $mount if true, then the backup dir will be mounted and unmounted automatically
     * @param array|null $db_intervals mysql only: if defined then back up only the active databases with one of these backup intervals
     * @return bool returns true if success
     * @author Ramil Valitov <ramilvalitov@gmail.com>
     */
    public static function run_backup($domain_id, $type, $backup_job, $mount = true, $db_intervals = null)
    {
        global $app, $conf;

        $domain_id = intval($domain_id);

        $sql = "SELECT * FROM web_domain WHERE (type = 'vhost' OR type = 'vhostsubdomain' OR type = 'vhostalias') AND domain_id = ?";
        $rec = $app->dbmaster->queryOneRecord($sql, $domain_id);
        if (empty($rec)) {
            $app->log('Failed to make backup of type ' . $type . ', because no information present about requested domain id ' . $domain_id, LOGLEVEL_ERROR);
            return false;
        }
        $server_id = intval($conf['server_id']);

        if ($mount && !self::mount_backup_dir($server_id)) {
            $app->log('Failed to make backup of type ' . $type . ' for domain id ' . $domain_id . ', because failed to mount backup directory', LOGLEVEL_ERROR);
            return false;
        }
        $ok = false;

        switch ($type) {
            case 'web':
                $ok = self::make_web_backup($rec, $backup_job);
                break;
            case 'mysql':
                $rec['server_id'] = $server_id;
                $ok = self::make_database_backup($rec, $backup_job, $db_intervals);
                break;
            default:
                $app->log('Failed to make backup, because backup type is unknown: ' . $type, LOGLEVEL_ERROR);
                break;
        }
        if ($mount)
            self::unmount_backup_dir($server_id);
        return $ok;
    }

    /**
     * Runs backups of all websites that have backups enabled with respect to their backup interval settings
     * @param int $server_id
     * @param string $backup_job backup tupe: auto or manual
     * @author Ramil Valitov <ramilvalitov@gmail.com>
     */
    public static function run_all_backups($server_id, $backup_job = "auto")
    {
        global $app;

        $server_id = intval($server_id);

        $sql = "SELECT * FROM web_domain WHERE server_id = ? AND (type = 'vhost' OR type = 'vhostsubdomain' OR type = 'vhostalias') AND active = 'y' AND backup_interval != 'none' AND backup_interval != ''";
        $domains = $app->dbmaster->queryAllRecords($sql, $server_id);

        if (!self::mount_backup_dir($server_id)) {
            $app->log('Failed to run regular backups routine because failed to mount backup directory', LOGLEVEL_ERROR);
            return;
        }
        self::backups_garbage_collection($server_id);

        $due_intervals = array('daily');
        if (date('w') == 0)
            $due_intervals[] = 'weekly';
        if (date('d') == '01')
            $due_intervals[] = 'monthly';
        foreach ($domains as $domain) {
            if (in_array($domain['backup_interval'], $due_intervals)) {
                self::run_backup($domain['domain_id'], 'web', $backup_job, false);
            }
        }

        // one run per website, it dumps only the databases that are due
        $sql = "SELECT DISTINCT d.domain_id FROM web_database as db INNER JOIN web_domain as d ON (d.domain_id = db.parent_domain_id) WHERE db.server_id = ? AND db.active = 'y' AND db.backup_interval IN (" . implode(',', array_fill(0, count($due_intervals), '?')) . ")";
        $databases = $app->dbmaster->queryAllRecords($sql, true, array_merge(array($server_id), $due_intervals));

        foreach ($databases as $database) {
            self::run_backup($database['domain_id'], 'mysql', $backup_job, false, $due_intervals);
        }
        self::unmount_backup_dir($server_id);
    }
}

?>
