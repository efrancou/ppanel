#!/usr/bin/env bash
# ispc3-docker.sh: ISPConfig 3 test containers with systemd as PID 1.
#
#   ./ispc3-docker.sh image   <os>                          build ispc3-<os>:min (os: debian12 | debian13)
#   ./ispc3-docker.sh install <os> <apache|nginx> [opts]    autoinstaller incl. ISPConfig 3 -> image ispc3-<os>:<web>
#   ./ispc3-docker.sh system  <os> <apache|nginx> [opts]    autoinstaller without ISPConfig -> ispc3-<os>:system-<web>
#   ./ispc3-docker.sh start   <name> <fqdn> <image> [docker run options...]
#   ./ispc3-docker.sh update  <name> <ispconfig3 git dir>   install the working tree with update.php
#   ./ispc3-docker.sh sync    <name> <ispconfig3 git dir>   copy only the files changed since the last update/sync
#                                                           (interface/ and server/ only, else use update)
#   ./ispc3-docker.sh join    <slave> <master> [<ispconfig3 git dir>]
#                                                           install ISPConfig 3 on <slave> (started from a
#                                                           system-* image) as a slave of <master>
#   ./ispc3-docker.sh server  <name>                        run server.sh until the datalog is processed
#   ./ispc3-docker.sh api-user <name> <user> <password>     remote API user with all functions
#   ./ispc3-docker.sh pg      <name>                        install PostgreSQL in <name> (PostgreSQL database tests)
#   ./ispc3-docker.sh sql     <name> <query>                query dbispconfig in <name> (the master)
#   ./ispc3-docker.sh rm      <name>...                     remove containers and their /var/www volumes
#   ./ispc3-docker.sh test    <name> [--filter=<re>] [--keep] [<dir>...]
#                                                           run tests/functional (and the *.test.php of each
#                                                           <dir> on the host) in <name>, see tests/README.md
#
# [opts] are extra options of the autoinstaller, e.g. --use-php=8.2 (fewer PHP versions, faster).
# Environment: FQDN (host name of the image builds, default server1.ispc3.test; start containers of
# an image with the same host name), MYSQL_ROOT_PW, ADMIN_PW (test passwords), ISPC3_NET (Docker
# network, default ispc3-net), PRIVILEGED=1 (--privileged instead of the capability list),
# LOGDIR (default ./ispc3-logs), AI_URL (tarball of the autoinstaller for "system"), BUILD_NAME (name of the
# build container, default ispc3-build-<os>-<web>-<mode>).
set -euo pipefail
export MSYS_NO_PATHCONV=1   # no effect on Linux; Git Bash on Windows would rewrite /paths

HERE="$(cd "$(dirname "$0")" && pwd)"
TESTS="$(cd "$HERE/.." && pwd)"   # before cygpath: tar takes "C:/..." for a remote host
command -v cygpath >/dev/null 2>&1 && HERE="$(cygpath -m "$HERE")"   # Git Bash: docker.exe needs C:/... paths
FQDN="${FQDN:-server1.ispc3.test}"
MYSQL_ROOT_PW="${MYSQL_ROOT_PW:-ispc3root}"
ADMIN_PW="${ADMIN_PW:-ispc3admin}"   # never "admin"
NET="${ISPC3_NET:-ispc3-net}"
LOGDIR="${LOGDIR:-$PWD/ispc3-logs}"
AI_URL="${AI_URL:-https://www.ispconfig.org/downloads/ispconfig-ai.tar.gz}"
mkdir -p "$LOGDIR"

log() { printf '[%s] %s\n' "$(date +%H:%M:%S)" "$*"; }
die() { printf 'ERROR: %s\n' "$*" >&2; exit 1; }

run_opts() {
	if [ "${PRIVILEGED:-0}" = 1 ]; then
		echo "--privileged --cgroupns=private"
	else
		# SYS_ADMIN: cgroup remount, mount namespaces of units; NET_ADMIN: UFW/iptables;
		# LINUX_IMMUTABLE: chattr +i of website dirs; DAC_READ_SEARCH, SYS_NICE: Pure-FTPd
		echo "--cgroupns=private --cap-add SYS_ADMIN --cap-add NET_ADMIN --cap-add LINUX_IMMUTABLE"
		echo "--cap-add DAC_READ_SEARCH --cap-add SYS_NICE"
		echo "--security-opt seccomp=unconfined --security-opt apparmor=unconfined"
	fi
	echo "--tmpfs /run:exec,mode=755 --tmpfs /run/lock --tmpfs /tmp:exec,mode=1777 --stop-signal SIGRTMIN+3"
}

# wait_boot <name>: until systemd reports running or degraded
wait_boot() {
	local s="" i
	for i in $(seq 1 120); do
		s="$(docker exec "$1" systemctl is-system-running 2>/dev/null || true)"
		case "$s" in
			running|degraded)
				log "systemd in $1: $s"
				[ "$s" = running ] || docker exec "$1" systemctl --failed --no-legend --plain || true
				return 0 ;;
		esac
		[ "$(docker inspect -f '{{.State.Running}}' "$1" 2>/dev/null)" = true ] || { docker logs "$1" 2>&1 | tail -n 20; die "container $1 stopped during the boot"; }
		sleep 2
	done
	die "systemd in $1 did not finish the boot (state: $s)"
}

# rm_containers <name>...: containers plus their /var/www volume <name>-www (ISPConfig sets
# chattr +i on website dirs, Docker can not delete such files: clear the flag first)
rm_containers() {
	local n img
	img="$(docker images --format '{{.Repository}}:{{.Tag}}' | grep -E '^ispc3-debian1[23]:min$' | head -n 1 || true)"
	for n in "$@"; do
		docker rm -f -v "$n" >/dev/null 2>&1 || true
		if docker volume inspect "$n-www" >/dev/null 2>&1; then
			docker run --rm --network none --cap-add LINUX_IMMUTABLE -v "$n-www:/v" --entrypoint chattr "${img:-debian:12}" -R -i /v >/dev/null 2>&1 || true
			docker volume rm "$n-www" >/dev/null
		fi
	done
}

# post_install <container> <ispc3|system>: container fixes and the test passwords
post_install() {
	docker exec -i -e PW="$MYSQL_ROOT_PW" -e APW="$ADMIN_PW" -e MODE="$2" "$1" bash -s <"$HERE/post-install.sh"
}

# build <ispc3|system> <os> <web> [autoinstaller options]: runs the autoinstaller in a new container
# of ispc3-<os>:min and commits it
build() {
	local mode="$1" os="$2" web="$3" c img opts logf
	shift 3
	case "$web" in apache|nginx) ;; *) die "web server must be apache or nginx" ;; esac
	docker image inspect "ispc3-$os:min" >/dev/null 2>&1 || die "image ispc3-$os:min missing, run: $0 image $os"
	if [ "$mode" = ispc3 ]; then img="ispc3-$os:$web"; else img="ispc3-$os:system-$web"; fi
	c="${BUILD_NAME:-ispc3-build-$os-$web-$mode}"; logf="$LOGDIR/$c.log"
	# the options of the HowtoForge guide, plus what a container needs
	opts="--use-ftp-ports=40110-40210 --no-quota --no-ntp --debug --i-know-what-i-am-doing"
	[ "$web" = nginx ] && opts="--use-nginx $opts"
	opts="$opts $*"
	rm_containers "$c"
	# no volume for /var/www here: its content must go into the image
	# shellcheck disable=SC2046
	docker run -d --name "$c" --hostname "$FQDN" $(run_opts) "ispc3-$os:min" >/dev/null
	wait_boot "$c"
	docker cp "$HERE/ai-system-only.php" "$c:/root/ai-system-only.php" >/dev/null
	log "Running the autoinstaller ($mode, $opts) in $c, log: $logf"
	if [ "$mode" = ispc3 ]; then
		# the production command; -t because get.ispconfig.org reads from the TTY of its shell
		# (without one it stops with "cannot open /dev/?")
		docker exec -t "$c" sh -c "wget -q -O - https://get.ispconfig.org | sh -s -- $opts" </dev/null >"$logf" 2>&1 || true
	else
		# what get.ispconfig.org does, then the autoinstaller through ai-system-only.php
		docker exec -e AI_URL="$AI_URL" -e OPTS="$opts" "$c" bash -c '
			command -v php >/dev/null || { apt-get update -qq && apt-get -y -qq install dialog && apt-get -y -qq install php-cli && apt-get -y -qq install php-mbstring; }
			rm -rf /tmp/ispconfig-ai && mkdir /tmp/ispconfig-ai
			curl -fsS -o /tmp/ispconfig-ai.tar.gz "$AI_URL" || exit 1
			tar -C /tmp/ispconfig-ai -xzf /tmp/ispconfig-ai.tar.gz && rm -f /tmp/ispconfig-ai.tar.gz
			cd /tmp/ispconfig-ai && php -q /root/ai-system-only.php /tmp/ispconfig-ai $OPTS
		' </dev/null >"$logf" 2>&1 || true
	fi
	# ispconfig.ai.php exits with 0 after an exception too: the result is in the output
	if grep -q 'Exception occurred' "$logf" || ! grep -Eq 'Installation ready|AI-SYSTEM-ONLY: done' "$logf"; then
		tail -n 30 "$logf"
		docker exec "$c" sh -c 'cat /root/ispconfig-install-log/setup-*.log' >"$LOGDIR/$c-setup.log" 2>&1 || true
		die "the autoinstaller failed, see $logf and $LOGDIR/$c-setup.log (container $c kept)"
	fi
	post_install "$c" "$mode"
	[ "$mode" = system ] || log "ISPConfig $(docker exec "$c" sed -n "s/^define('ISPC_APP_VERSION', '\([^']*\)');.*/\1/p" /usr/local/ispconfig/server/lib/config.inc.php) installed"
	docker stop -t 120 "$c" >/dev/null
	docker commit "$c" "$img" >/dev/null
	rm_containers "$c"
	log "Image $img created"
}

# start <name> <fqdn> <image> [docker run options]
start() {
	local name="$1" fqdn="$2" img="$3" u
	shift 3
	docker network inspect "$NET" >/dev/null 2>&1 || docker network create "$NET" >/dev/null
	rm_containers "$name"
	# shellcheck disable=SC2046
	docker run -d --name "$name" --hostname "$fqdn" --network "$NET" --network-alias "$fqdn" \
		--mount "type=volume,src=$name-www,dst=/var/www" $(run_opts) "$@" "$img" >/dev/null
	wait_boot "$name"
	# timers with Persistent=true may start their service during the boot, before MariaDB runs
	for u in $(docker exec "$name" systemctl --failed --no-legend --plain --type=service | awk '{print $1}'); do
		if docker exec "$name" systemctl cat "${u%.service}.timer" >/dev/null 2>&1; then
			docker exec "$name" systemctl restart "$u" && log "restarted $u (timer ran during the boot)" || log "$u fails"
		fi
	done
	docker exec "$name" sh -c 'hostname -f > /etc/mailname'
	log "Container $name ($fqdn) started from $img"
}

# write_ini <name> <join y|n> <master fqdn>: /root/ispc3-auto.ini, the answers of install.php and update.php
write_ini() {
	local name="$1" join="$2" master="$3" fqdn web ui=y
	fqdn="$(docker exec "$name" hostname -f)"
	web=nginx
	docker exec "$name" test -d /etc/apache2 && web=apache
	[ "$join" = y ] && ui=n
	docker exec -i "$name" sh -c 'cat > /root/ispc3-auto.ini && chmod 600 /root/ispc3-auto.ini' <<EOF
[install]
language=en
install_mode=expert
hostname=$fqdn
mysql_hostname=localhost
mysql_port=3306
mysql_root_user=root
mysql_root_password=$MYSQL_ROOT_PW
mysql_database=dbispconfig
mysql_charset=utf8mb4
http_server=$web
ispconfig_port=8080
ispconfig_use_ssl=y
ispconfig_admin_password=$ADMIN_PW
create_ssl_server_certs=y
ignore_hostname_dns=n
ispconfig_postfix_ssl_symlink=y
ispconfig_pureftpd_ssl_symlink=y

[ssl_cert]
ssl_cert_country=DE
ssl_cert_state=Test
ssl_cert_locality=Test
ssl_cert_organisation=ISPConfig test
ssl_cert_organisation_unit=IT
ssl_cert_common_name=$fqdn
ssl_cert_email=hostmaster@ispc3.test

[expert]
mysql_ispconfig_user=ispconfig
mysql_ispconfig_password=ispc3dbpass
join_multiserver_setup=$join
mysql_master_hostname=$master
mysql_master_port=3306
mysql_master_root_user=root
mysql_master_root_password=$MYSQL_ROOT_PW
mysql_master_database=dbispconfig
configure_mail=y
configure_jailkit=y
configure_ftp=y
configure_dns=y
configure_webserver=y
configure_firewall=y
install_ispconfig_web_interface=$ui

[update]
do_backup=no
mysql_root_password=$MYSQL_ROOT_PW
mysql_master_hostname=$master
mysql_master_port=3306
mysql_master_root_user=root
mysql_master_root_password=$MYSQL_ROOT_PW
mysql_master_database=dbispconfig
reconfigure_permissions_in_master_database=no
reconfigure_services=yes
ispconfig_port=8080
create_new_ispconfig_ssl_cert=no
reconfigure_crontab=yes
create_ssl_server_certs=y
ignore_hostname_dns=n
ispconfig_postfix_ssl_symlink=y
ispconfig_pureftpd_ssl_symlink=y
svc_detect_change_mail_server=yes
svc_detect_change_web_server=yes
svc_detect_change_dns_server=yes
svc_detect_change_xmpp_server=yes
svc_detect_change_firewall_server=yes
svc_detect_change_vserver_server=yes
svc_detect_change_db_server=yes
EOF
}

# copy_src <name> <git dir>: the working tree (tracked and untracked, not ignored files, LF as
# in the repository) to /root/ispconfig3_src; a temporary index per run leaves the real one alone
# src_tree <git dir>: the working tree incl. local changes and untracked files as a git tree object
src_tree() {
	(cd "$1" && idx="$(git rev-parse --git-dir)/ispc3-docker.$$.index" && cp "$(git rev-parse --git-dir)/index" "$idx" \
		&& GIT_INDEX_FILE="$idx" git add -A && GIT_INDEX_FILE="$idx" git write-tree; rm -f "$idx") || die "can not read the working tree of $1"
}

copy_src() {
	local name="$1" src="$2" tree
	tree="$(src_tree "$src")"
	log "Copying $src (tree $tree, $(git -C "$src" rev-parse --short HEAD) plus local changes) to $name:/root/ispconfig3_src"
	docker exec "$name" sh -c 'rm -rf /root/ispconfig3_src && mkdir -p /root/ispconfig3_src'
	git -C "$src" -c core.autocrlf=false -c core.eol=lf archive --format=tar "$tree" | docker exec -i "$name" tar -x -C /root/ispconfig3_src
	docker exec "$name" test -f /root/ispconfig3_src/install/update.php || die "copy to $name failed"
	echo "$tree" | docker exec -i "$name" sh -c 'cat > /root/ispconfig3_src/.ispc3-tree'
}

update() {
	local name="$1" src="$2" logf master
	logf="$LOGDIR/$name-update.log"
	copy_src "$name" "$src"
	master="$(docker exec "$name" php -r 'require "/usr/local/ispconfig/server/lib/config.inc.php"; echo $conf["dbmaster_host"] != "" ? $conf["dbmaster_host"] : $conf["db_host"];')"
	write_ini "$name" n "$master"
	log "Running update.php in $name, log: $logf"
	docker exec "$name" sh -c 'cd /root/ispconfig3_src/install && php -q update.php --autoinstall=/root/ispc3-auto.ini' </dev/null >"$logf" 2>&1 || true
	# update.php ends with "Update finished." and exits with 0 also when it stops with die()
	grep -q '^Update finished\.' "$logf" || { tail -n 30 "$logf"; die "update.php did not finish, see $logf"; }
	# every update.php run dumps the database (about 300 MB), keep only the newest dump
	docker exec "$name" sh -c 'ls -t /root/ispconfig_db_backup_*.sql 2>/dev/null | tail -n +2 | xargs -r rm -f'
	# the tests use the remote API, the update disables it while there is no remote user
	docker exec "$name" sed -i 's/^remote_api_allowed=.*/remote_api_allowed=yes/' /usr/local/ispconfig/security/security_settings.ini
	# the installed tree, the base of the next sync
	docker exec "$name" cp /root/ispconfig3_src/.ispc3-tree /root/.ispc3-installed-tree
	# test system: log all PHP messages of panel and server (display_errors stays off); an own local config is kept
	docker exec "$name" sh -c 'for d in interface server; do f=/usr/local/ispconfig/$d/lib/config.inc.local.php
		[ -e "$f" ] || { printf "<?php\n\$conf[\"error_reporting\"] = E_ALL;\n" > "$f"; chmod 600 "$f"; [ $d = server ] || chown ispconfig:ispconfig "$f"; }; done'
	log "ISPConfig $(docker exec "$name" sed -n "s/^define('ISPC_APP_VERSION', '\([^']*\)');.*/\1/p" /usr/local/ispconfig/server/lib/config.inc.php) updated from $src"
}

# sync <name> <git dir>: copies the files of interface/ and server/ that changed since the last update or sync
# into /usr/local/ispconfig (a changed file keeps its owner and mode, a new one gets those of its directory and
# 0750), deletes removed files. Changes anywhere else (install/, SQL, templates of the installer) need update.
sync_src() {
	local name="$1" src="$2" old new changed other files
	old="$(docker exec "$name" cat /root/.ispc3-installed-tree 2>/dev/null)" || die "$name: no installed tree, run update first"
	new="$(src_tree "$src")"
	if [ "$old" = "$new" ]; then log "$name: nothing to sync"; return 0; fi
	git -C "$src" cat-file -e "$old^{tree}" 2>/dev/null || die "$name: tree $old of the last update is not in $src, run update"
	changed="$(git -C "$src" diff-tree -r --no-renames --name-status "$old" "$new")"
	# tests/ and remoting_client/ are copied by "test", docs/ is not installed, interface/lib/config.inc.php is written by the installer
	other="$(printf '%s\n' "$changed" | cut -f2 | grep -v -E '^(interface|server|tests|remoting_client|docs)/|\.md$' || true)"
	other="$other$(printf '%s\n' "$changed" | cut -f2 | grep -x -E 'interface/lib/config\.inc\.php|server/scripts/run-getmail\.sh' || true)"
	[ -z "$other" ] || die "changes that need update: $(echo $other)"
	changed="$(printf '%s\n' "$changed" | grep -E $'^[A-Z]\t(interface|server)/' || true)"
	log "Syncing $(printf '%s\n' "$changed" | grep -c . || true) files of $src (tree $new) to $name"
	docker exec "$name" sh -c 'rm -rf /root/ispc3-sync && mkdir -p /root/ispc3-sync'
	mapfile -t files < <(printf '%s\n' "$changed" | grep -v -E $'^(D\t|$)' | cut -f2)
	if [ "${#files[@]}" -gt 0 ]; then
		git -C "$src" -c core.autocrlf=false -c core.eol=lf archive --format=tar "$new" -- "${files[@]}" | docker exec -i "$name" tar -x -C /root/ispc3-sync
	fi
	printf '%s\n' "$changed" | docker exec -i "$name" sh -c '
		set -e
		while IFS="$(printf "\t")" read -r st f; do
			[ -n "$f" ] || continue
			dst="/usr/local/ispconfig/$f"
			if [ "$st" = D ]; then rm -f "$dst"; rmdir -p --ignore-fail-on-non-empty "$(dirname "$dst")"; continue; fi
			dir="$(dirname "$dst")"
			if [ ! -d "$dir" ]; then p="$dir"; while [ ! -d "$p" ]; do p="$(dirname "$p")"; done
				o="$(stat -c %U:%G "$p")"; mkdir -p "$dir"; q="$dir"
				while [ "$q" != "$p" ]; do chown "$o" "$q"; chmod 750 "$q"; q="$(dirname "$q")"; done; fi
			if [ -e "$dst" ]; then own="$(stat -c %U:%G "$dst")"; mode="$(stat -c %a "$dst")"
			else own="$(stat -c %U:%G "$dir")"; mode=750; fi
			cp "/root/ispc3-sync/$f" "$dst"; chown "$own" "$dst"; chmod "$mode" "$dst"
		done
		rm -rf /root/ispc3-sync'
	echo "$new" | docker exec -i "$name" sh -c 'cat > /root/.ispc3-installed-tree'
}

join() {
	local slave="$1" master="$2" src="${3:-}" mfqdn ver logf
	logf="$LOGDIR/$slave-install.log"
	mfqdn="$(docker exec "$master" hostname -f)"
	log "Master $master: MariaDB on all addresses, root login from the network"
	docker exec "$master" sh -c "printf '[mysqld]\nbind-address = 0.0.0.0\n' > /etc/mysql/mariadb.conf.d/99-ispc3-test.cnf && systemctl restart mariadb"
	docker exec "$master" mysql -e "CREATE USER IF NOT EXISTS 'root'@'%' IDENTIFIED BY '$MYSQL_ROOT_PW'; GRANT ALL PRIVILEGES ON *.* TO 'root'@'%' WITH GRANT OPTION; FLUSH PRIVILEGES;"
	docker exec "$slave" mysql -h "$mfqdn" -u root "-p$MYSQL_ROOT_PW" -e 'SELECT 1' >/dev/null || die "$slave can not reach the MariaDB of $mfqdn"
	if [ -n "$src" ]; then
		copy_src "$slave" "$src"
	else
		ver="$(docker exec "$master" sed -n "s/^define('ISPC_APP_VERSION', '\([^']*\)');.*/\1/p" /usr/local/ispconfig/server/lib/config.inc.php)"
		log "Downloading ISPConfig $ver (the version of the master) into $slave"
		docker exec "$slave" sh -c "rm -rf /root/ispconfig3_src && mkdir -p /root/ispconfig3_src && curl -fsSL https://www.ispconfig.org/downloads/ISPConfig-$ver.tar.gz | tar -xz -C /root/ispconfig3_src --strip-components=1" \
			|| die "download of ISPConfig $ver failed"
	fi
	write_ini "$slave" y "$mfqdn"
	log "Running install.php (expert mode, join $mfqdn) in $slave, log: $logf"
	docker exec "$slave" sh -c 'cd /root/ispconfig3_src/install && php -q install.php --autoinstall=/root/ispc3-auto.ini' </dev/null >"$logf" 2>&1 || true
	grep -q '^Installation completed\.' "$logf" || { tail -n 30 "$logf"; die "install.php did not finish, see $logf"; }
	# what the autoinstaller does after install.php: the PHP versions in ISPConfig (master database,
	# then copied into the local one), the PHP-FPM drop-ins, Rspamd started
	docker exec -i -e PW="$MYSQL_ROOT_PW" -e M="$mfqdn" "$slave" bash -s <<'EOS'
set -e
id="$(php -r 'require "/usr/local/ispconfig/server/lib/config.inc.php"; echo (int)$conf["server_id"];')"
for d in /etc/php/*/fpm; do
	v="$(basename "$(dirname "$d")")"; j="php$(echo "$v" | tr . _)"
	mysql -h "$M" -u root "-p$PW" dbispconfig -e "INSERT IGNORE INTO server_php (sys_userid, sys_groupid, sys_perm_user, sys_perm_group, sys_perm_other, server_id, client_id, name, php_fastcgi_binary, php_fastcgi_ini_dir, php_fpm_init_script, php_fpm_ini_dir, php_fpm_pool_dir, php_fpm_socket_dir, php_cli_binary, php_jk_section, active, sortprio) VALUES (1, 1, 'riud', 'riud', '', $id, 0, 'PHP $v', '/usr/bin/php-cgi$v', '/etc/php/$v/cgi', '/etc/init.d/php$v-fpm', '/etc/php/$v/fpm', '/etc/php/$v/fpm/pool.d', '/run/php', '/usr/bin/php$v', '$j', 'y', 0)"
	mkdir -p "/etc/systemd/system/php$v-fpm.service.d"
	printf '[Service]\nReadWritePaths=/usr/local/ispconfig/interface/temp\n' > "/etc/systemd/system/php$v-fpm.service.d/ispconfig.conf"
done
mysqldump -h "$M" -u root "-p$PW" --single-transaction --skip-triggers --no-create-info --skip-add-locks --skip-comments --compact --replace dbispconfig server_php --where="server_id=$id" | mysql dbispconfig
systemctl daemon-reload
for d in /etc/php/*/fpm; do systemctl restart "php$(basename "$(dirname "$d")")-fpm"; done
systemctl start rspamd
EOS
	log "Slave $slave joined $mfqdn as server $(docker exec "$slave" php -r 'require "/usr/local/ispconfig/server/lib/config.inc.php"; echo (int)$conf["server_id"];')"
}

# server <name>: server.sh until server.updated reaches the newest datalog entry for this server
server() {
	local name="$1" i out st
	for i in $(seq 1 40); do
		out="$(docker exec "$name" /usr/local/ispconfig/server/server.sh 2>&1 || true)"
		[ -z "$out" ] || printf '%s\n' "$out"
		st="$(docker exec "$name" php -r '
			require "/usr/local/ispconfig/server/lib/config.inc.php";
			$m = $conf["dbmaster_host"] != "" && $conf["dbmaster_host"] != $conf["db_host"];
			mysqli_report(MYSQLI_REPORT_OFF);
			$db = $m ? new mysqli($conf["dbmaster_host"], $conf["dbmaster_user"], $conf["dbmaster_password"], $conf["dbmaster_database"], (int)$conf["dbmaster_port"])
			         : new mysqli($conf["db_host"], $conf["db_user"], $conf["db_password"], $conf["db_database"], (int)$conf["db_port"]);
			$id = (int)$conf["server_id"];
			$r = $db->query("SELECT (SELECT updated FROM server WHERE server_id = $id) AS done, (SELECT IFNULL(MAX(datalog_id), 0) FROM sys_datalog WHERE server_id IN (0, $id)) AS last")->fetch_assoc();
			echo $r["done"], " ", $r["last"];')"
		if [ "${st% *}" -ge "${st#* }" ] 2>/dev/null; then log "$name: datalog processed up to ${st% *}"; return 0; fi
		sleep 3
	done
	die "$name: datalog not processed (updated/newest: $st)"
}

# api_user <name> <user> <password>: a remote API user with all functions (as "Remote Users" in the panel)
api_user() {
	docker exec -i -e U="$2" -e P="$3" "$1" bash -s <<'EOS'
set -e
funcs="$(php -r '$function_list = array(); foreach(glob("/usr/local/ispconfig/interface/web/*/lib/remote.conf.php") as $f) include $f; echo implode(";", array_keys($function_list));')"
hash="$(php -r 'echo crypt($argv[1], "\$6\$rounds=5000\$" . bin2hex(random_bytes(8)) . "\$");' "$P")"
mysql dbispconfig -e "DELETE FROM remote_user WHERE remote_username = '$U';
	INSERT INTO remote_user (sys_userid, sys_groupid, sys_perm_user, sys_perm_group, remote_username, remote_password, remote_access, remote_ips, remote_functions)
	VALUES (1, 1, 'riud', 'riud', '$U', '$hash', 'y', '', '$funcs')"
EOS
}

# pg <name>: PostgreSQL and the pgsql extension of the CLI PHP in <name>, the client database plugin sets up its
# role on first use (the tests enable PostgreSQL databases in the panel themselves)
pg() {
	docker exec "$1" bash -c 'set -e; export DEBIAN_FRONTEND=noninteractive; apt-get update -qq
		apt-get install -y -qq postgresql sudo "php$(php -r "echo PHP_MAJOR_VERSION, \".\", PHP_MINOR_VERSION;")-pgsql" >/dev/null
		systemctl enable --now postgresql'
	log "$1: PostgreSQL $(docker exec "$1" psql --version | awk '{print $3}') installed"
}

# run_tests <name> [options] [<dir>...]: copies tests/ and each <dir> into a new directory /root/ispc3-tests.*
# of <name> (parallel runs do not share one) and runs them
run_tests() {
	local name="$1" a i=0 d rc=0 args=()
	shift
	d="$(docker exec "$name" mktemp -d /root/ispc3-tests.XXXXXX)"
	tar -C "$TESTS/.." -cf - --exclude=tests/docker tests remoting_client | docker exec -i "$name" tar -x -C "$d"
	for a in "$@"; do
		case "$a" in
			--*) args+=("$a") ;;
			*) [ -d "$a" ] || die "no directory $a"
			   i=$((i + 1))
			   docker exec "$name" mkdir -p "$d/extra/$i"
			   tar -C "$a" -cf - . | docker exec -i "$name" tar -x -C "$d/extra/$i"
			   args+=("$d/extra/$i") ;;
		esac
	done
	# the functional tests run first, also when other directories are given
	[ "$i" -eq 0 ] || args=("$d/tests/functional" "${args[@]}")
	# no server.sh/cron.sh from cron while the tests run: processDatalog() does not wait for its lock
	# (a parallel run that paused cron first restores it; the backup of a killed run is restored first)
	docker exec "$name" sh -c '[ -e /root/.ispc3-crontab ] && ! pgrep -f "tests/ru[n].php" >/dev/null \
		&& crontab /root/.ispc3-crontab && rm -f /root/.ispc3-crontab' || true
	if docker exec "$name" sh -c '[ ! -e /root/.ispc3-crontab ] && crontab -l > /root/.ispc3-crontab.new 2>/dev/null \
		&& mv /root/.ispc3-crontab.new /root/.ispc3-crontab \
		&& grep -v "/usr/local/ispconfig/server/\(server\|cron\)\.sh" /root/.ispc3-crontab | crontab -'; then
		trap "docker exec '$name' sh -c 'crontab /root/.ispc3-crontab && rm -f /root/.ispc3-crontab'" EXIT
	fi
	docker exec -e ISPC_ADMIN_PASSWORD="$ADMIN_PW" -e ISPC_TEST_VERBOSE "$name" php "$d/tests/run.php" "${args[@]}" || rc=$?
	docker exec "$name" rm -rf "$d"
	return "$rc"
}

cmd="${1:-}"
[ $# -gt 0 ] && shift
case "$cmd" in
	image)
		[ $# -eq 1 ] || die "usage: $0 image debian12|debian13"
		case "$1" in debian12) base=debian:12 ;; debian13) base=debian:13 ;; *) die "unknown os $1" ;; esac
		docker build --build-arg BASE_IMAGE="$base" -t "ispc3-$1:min" "$HERE" ;;
	install) [ $# -ge 2 ] || die "usage: $0 install <os> <web> [opts]"; build ispc3 "$@" ;;
	system) [ $# -ge 2 ] || die "usage: $0 system <os> <web> [opts]"; build system "$@" ;;
	start) [ $# -ge 3 ] || die "usage: $0 start <name> <fqdn> <image> [docker options]"; start "$@" ;;
	update) [ $# -eq 2 ] || die "usage: $0 update <name> <git dir>"; update "$@" ;;
	sync) [ $# -eq 2 ] || die "usage: $0 sync <name> <git dir>"; sync_src "$@" ;;
	join) [ $# -ge 2 ] || die "usage: $0 join <slave> <master> [<git dir>]"; join "$@" ;;
	server) [ $# -eq 1 ] || die "usage: $0 server <name>"; server "$1" ;;
	api-user) [ $# -eq 3 ] || die "usage: $0 api-user <name> <user> <password>"; api_user "$@" ;;
	pg) [ $# -eq 1 ] || die "usage: $0 pg <name>"; pg "$1" ;;
	test) [ $# -ge 1 ] || die "usage: $0 test <name> [--filter=<re>] [--keep] [<dir>...]"; run_tests "$@" ;;
	sql) [ $# -eq 2 ] || die "usage: $0 sql <name> <query>"; docker exec "$1" mysql -t dbispconfig -e "$2" ;;
	rm) [ $# -ge 1 ] || die "usage: $0 rm <name>..."; rm_containers "$@" ;;
	*) sed -n '2,28p' "$0"; exit 2 ;;
esac
