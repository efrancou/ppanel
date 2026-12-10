# ISPConfig 3 in Docker for testing

This directory contains the files to run real ISPConfig 3 servers (systemd, Apache or nginx, Postfix,
Dovecot, Rspamd, BIND, Pure-FTPd, MariaDB) in Docker containers, to reproduce bugs and to test
changes of this repository on a complete system.

All commands below assume that the current directory is `tests/docker/` of an ISPConfig 3 checkout,
so the git working tree is `../..`.

## Overview

- A container is a full server: systemd runs as PID 1 (needs cgroup v2 and a few capabilities, no
  `--privileged`), the services run as on a VM.
- The reference installation is what the production ISPConfig autoinstaller
  (`https://get.ispconfig.org`, the HowtoForge "Perfect Server Automated ISPConfig 3 Installation")
  creates. It installs the packages of the distribution and of third party repositories (Rspamd,
  PHP 5.6 to 8.5 from deb.sury.org) and the latest stable ISPConfig 3. That takes 9 to 40 minutes,
  so the result is saved with `docker commit` and every test starts from that image in seconds.
- A change is tested by copying the git working tree into the container (`git archive`, LF line
  endings) and running ISPConfig's `update.php` with an answer file (non-interactive, about 40 to 60
  seconds).
- `ispc3-docker.sh` wraps all of this; the sections below also show the plain commands.

Files in this directory:

| File | Purpose |
|---|---|
| `Dockerfile` | Image `ispc3-<os>:min`: a fresh Debian with systemd as PID 1, nothing of ISPConfig |
| `container-init` | Entrypoint of the image: makes the cgroup tree writable, then execs `/sbin/init` |
| `post-install.sh` | Runs in the container after the autoinstaller: test passwords, container fixes and test tools (rar from Debian non-free) |
| `ispc3-auto.ini` | Answer file for `update.php` and `install.php` (single server or master, Apache) |
| `ai-system-only.php` | Runs the autoinstaller up to the ISPConfig installation and stops (for a slave) |
| `api-demo.php` | Creates a client, website, database and mail domain with mailbox through the remote API |
| `ispc3-docker.sh` | Helper for all steps (`./ispc3-docker.sh` without arguments prints the usage) |

`ispc3-docker.sh` writes its logs to `./ispc3-logs/` (ignored by git). The examples below put their
log files there as well.

Tested with Docker 28 and 29 (cgroup v2), Debian 12, Apache, ISPConfig 3.3.2p1 as the base
installation.

## Quick start

```bash
RUN_OPTS="--cgroupns=private --cap-add SYS_ADMIN --cap-add NET_ADMIN --cap-add LINUX_IMMUTABLE --cap-add DAC_READ_SEARCH --cap-add SYS_NICE --security-opt seccomp=unconfined --security-opt apparmor=unconfined --tmpfs /run:exec,mode=755 --tmpfs /run/lock --tmpfs /tmp:exec,mode=1777 --stop-signal SIGRTMIN+3"
mkdir -p ispc3-logs
docker build --build-arg BASE_IMAGE=debian:12 -t ispc3-debian12:min .
docker run -d --name ispc3-build --hostname server1.ispc3.test $RUN_OPTS ispc3-debian12:min
until docker exec ispc3-build systemctl is-system-running 2>/dev/null | grep -qE '^(running|degraded)$'; do sleep 2; done
docker exec -t ispc3-build sh -c 'wget -q -O - https://get.ispconfig.org | sh -s -- --use-ftp-ports=40110-40210 --no-quota --no-ntp --debug --i-know-what-i-am-doing' </dev/null >ispc3-logs/ai.log 2>&1; grep -a 'Installation ready' ispc3-logs/ai.log
docker exec -i -e PW=ispc3root -e APW=ispc3admin -e MODE=ispc3 ispc3-build bash -s < post-install.sh
docker stop -t 120 ispc3-build && docker commit ispc3-build ispc3-debian12:apache && docker rm -f ispc3-build
./ispc3-docker.sh start ispc3-test server1.ispc3.test ispc3-debian12:apache -p 127.0.0.1:8080:8080
./ispc3-docker.sh update ispc3-test ../..
```

The panel is then at `https://127.0.0.1:8080/` (user `admin`, password `ispc3admin`); MariaDB root
has the password `ispc3root`. After each change in the working tree:
`./ispc3-docker.sh update ispc3-test ../..`, or `./ispc3-docker.sh sync ispc3-test ../..` when only
files below `interface/` and `server/` changed since the last update (see the loop in section 3).

`start` creates the network `ispc3-net` and the container with a `/var/www` volume, and waits for
systemd (see [Snapshots and reset](#6-snapshots-and-reset)). The image and the snapshot can also be
created with the helper alone: `./ispc3-docker.sh image debian12` and
`./ispc3-docker.sh install debian12 apache` (the same commands as above; the build container is
then named `ispc3-build-debian12-apache-ispc3`).

## 1. Requirements and preflight

- Docker with cgroup v2 (every current Linux distribution, Docker Desktop with the WSL2 engine).
- Bash for `ispc3-docker.sh` (on Windows: Git Bash).
- Disk and RAM as listed at the end of this section.
- Network access during the image builds to deb.debian.org, packages.sury.org, rspamd.com,
  ispconfig.org, git.ispconfig.org, github.com and phpmyadmin.net.

Check that systemd can run as PID 1:

```bash
docker version --format '{{.Server.Version}}'            # Docker works
docker info --format '{{.CgroupVersion}}'                 # must print 2 (cgroup v2)
docker build --build-arg BASE_IMAGE=debian:12 -t ispc3-debian12:min .
docker run -d --name ispc3-probe --hostname probe.ispc3.test $RUN_OPTS ispc3-debian12:min
sleep 10; docker exec ispc3-probe systemctl is-system-running   # running (or degraded) = systemd works
docker logs ispc3-probe | tail -n 5; docker rm -f ispc3-probe
```

`RUN_OPTS` is defined in the quick start. Expected: `running`. Failures and what to do:

| Symptom | Cause, fix |
|---|---|
| `cgroup v2 is required` in `docker logs` | The host uses cgroup v1. Use a host with cgroup v2. |
| `/sys/fs/cgroup is read-only` | `--cgroupns=private` or `SYS_ADMIN` was dropped by the runtime. Try `--privileged --cgroupns=private` instead of the `--cap-add`/`--security-opt` options (`PRIVILEGED=1` for the helper). |
| `Failed to connect to bus` for a long time, container exits | systemd can not run in this environment (e.g. gVisor, a runtime without capabilities, rootless Docker without cgroup delegation). Use a VM with Debian 12 instead. |

Resources per container: RAM about 600 MB right after the start, more under load (twelve PHP-FPM
masters, MariaDB, Rspamd, Redis, BIND, Postfix, Dovecot; ClamAV is masked). Image
`ispc3-debian12:min` 430 MB, `ispc3-debian12:apache` 3.2 GB. The autoinstaller needs 9 to 40
minutes, most of it for the PHP packages. Starting a container from the saved image takes about 20
seconds until systemd reports `running`.

## 2. The image

`ispc3-debian12:min` is a fresh Debian with systemd as PID 1, the state of a new server of a hoster
([`Dockerfile`](Dockerfile), [`container-init`](container-init)).

```bash
docker build --build-arg BASE_IMAGE=debian:12 -t ispc3-debian12:min .   # Debian 12 (main test system)
docker build --build-arg BASE_IMAGE=debian:13 -t ispc3-debian13:min .   # Debian 13
```

The image masks the units that can not work in a container (consoles, kernel modules, remounts,
time sync, udev, quota, ClamAV), removes Debian's `policy-rc.d` (a server does not have it, the
package scripts must start their services), keeps `resolvconf` from replacing `/etc/resolv.conf`
and adds a `PrivateUsers=false` drop-in for `redis-server`.

Run options (all of them are needed; the helper's `run_opts` uses the same list):

```bash
docker run -d --name <name> --hostname <fqdn> \
  --cgroupns=private --cap-add SYS_ADMIN --cap-add NET_ADMIN --cap-add LINUX_IMMUTABLE \
  --cap-add DAC_READ_SEARCH --cap-add SYS_NICE \
  --security-opt seccomp=unconfined --security-opt apparmor=unconfined \
  --tmpfs /run:exec,mode=755 --tmpfs /run/lock --tmpfs /tmp:exec,mode=1777 \
  --stop-signal SIGRTMIN+3 \
  [--network ispc3-net --network-alias <fqdn>] [--mount type=volume,src=<name>-www,dst=/var/www] \
  [-p 127.0.0.1:8080:8080] <image>
```

- `--cgroupns=private` + `SYS_ADMIN`: Docker mounts the cgroup v2 file system read-only;
  `container-init` remounts the container's own cgroup tree read-write, then execs `/sbin/init`.
  `SYS_ADMIN` and `seccomp=unconfined` also let systemd set up the mount namespaces of the units
  (`PrivateTmp=` and so on).
- `NET_ADMIN`: UFW and iptables (the rules apply to the container's network namespace only).
- `LINUX_IMMUTABLE`: ISPConfig runs `chattr +i` on website directories. overlayfs does not support
  that flag, so in test containers `/var/www` is a volume (the file system of the Docker host).
- `DAC_READ_SEARCH`, `SYS_NICE`: Pure-FTPd does not start without them (`Unable to switch capabilities`).
- `--tmpfs /run`, `/run/lock`, `/tmp`: what systemd expects; nothing in `/tmp` ends up in an image.
- `--stop-signal SIGRTMIN+3` (also `STOPSIGNAL` in the image): `docker stop` shuts systemd down cleanly.
- `--hostname` must be a FQDN with at least two dots (`hostname -f` = `server1.ispc3.test`). The
  autoinstaller refuses short names, and ISPConfig writes the name into its database, its
  certificate and the Postfix configuration, so a container of a saved image must get the same
  host name as the container the image was built in.
- `--privileged --cgroupns=private` works instead of the capability list, but gives the container
  the devices and kernel settings of the host.

## 3. Installing ISPConfig 3

### 3a. The reference installation (production autoinstaller)

Single server with Apache, in a new container of `ispc3-debian12:min` (no `/var/www` volume here,
its content has to go into the image):

```bash
docker run -d --name ispc3-build --hostname server1.ispc3.test $RUN_OPTS ispc3-debian12:min
until docker exec ispc3-build systemctl is-system-running 2>/dev/null | grep -qE '^(running|degraded)$'; do sleep 2; done
docker exec -t ispc3-build sh -c 'wget -q -O - https://get.ispconfig.org | sh -s -- --use-ftp-ports=40110-40210 --no-quota --no-ntp --debug --i-know-what-i-am-doing' </dev/null >ispc3-logs/ai.log 2>&1
grep -a 'Exception occurred' ispc3-logs/ai.log; grep -a 'Installation ready' ispc3-logs/ai.log   # success: only the second one prints
docker exec -i -e PW=ispc3root -e APW=ispc3admin -e MODE=ispc3 ispc3-build bash -s < post-install.sh
docker stop -t 120 ispc3-build && docker commit ispc3-build ispc3-debian12:apache && docker rm -f ispc3-build
```

With the helper: `./ispc3-docker.sh install debian12 apache [extra autoinstaller options]`. For nginx
instead of Apache add `--use-nginx` to the options and commit as `ispc3-debian12:nginx` (helper:
`./ispc3-docker.sh install debian12 nginx`).

- `-t` is required: the `get.ispconfig.org` script runs the PHP part with `< /dev/<tty of its shell>`;
  without a TTY it fails with `sh: 72: cannot open /dev/?: No such file`.
- `--i-know-what-i-am-doing`: no confirmation prompt. `--debug`: every command with its exit code in
  the log (`/root/ispconfig-install-log/setup-*.log` in the container).
- `--use-ftp-ports=40110-40210`: the passive FTP range of the HowtoForge guide.
- `--no-quota` (the autoinstaller would edit `/etc/fstab` and remount `/`, impossible in a container)
  and `--no-ntp` (no `CAP_SYS_TIME`): the only differences to the options of a real server.
- Faster variant for development: `--use-php=8.2` installs only one PHP version (from sury) instead
  of 5.6 to 8.5.
- `--channel=dev` installs the `develop` branch of git.ispconfig.org instead of the stable release.
- `ispconfig.ai.php` exits with 0 even after an error, so check the log text, not the exit code.
- The autoinstaller prints random passwords at the end (`Your ISPConfig admin password is: ...`,
  `Your MySQL root password is: ...`). [`post-install.sh`](post-install.sh) replaces them with known
  test passwords (MariaDB root `ispc3root` in MariaDB, `/etc/mysql/debian.cnf` and ISPConfig's
  `server/lib/mysql_clientdb.conf`; admin `ispc3admin` in `sys_user`), installs the quota tools that
  `--no-quota` skips and makes Postgrey listen on `127.0.0.1` (see [Pitfalls](#8-pitfalls)). Never
  use `admin` as the admin password. The helper takes other passwords from `MYSQL_ROOT_PW` and
  `ADMIN_PW`.

Check the result (ISPConfig version, services):

```bash
docker network create ispc3-net 2>/dev/null || true
docker run -d --name ispc3-test --hostname server1.ispc3.test --network ispc3-net --network-alias server1.ispc3.test \
  -p 127.0.0.1:8080:8080 --mount type=volume,src=ispc3-test-www,dst=/var/www $RUN_OPTS ispc3-debian12:apache
until docker exec ispc3-test systemctl is-system-running 2>/dev/null | grep -qE '^(running|degraded)$'; do sleep 2; done
docker exec ispc3-test grep ISPC_APP_VERSION /usr/local/ispconfig/server/lib/config.inc.php
docker exec ispc3-test systemctl --failed
docker exec ispc3-test ss -ltnp
```

`./ispc3-docker.sh start ispc3-test server1.ispc3.test ispc3-debian12:apache -p 127.0.0.1:8080:8080`
does the same plus the waits and fixes described in [Snapshots and reset](#6-snapshots-and-reset).

### 3b. Installing a git working tree (testing a change)

```bash
./ispc3-docker.sh update ispc3-test ../..
```

copies the working tree into the container and runs `update.php`. The plain commands follow.

**Copy the working tree into the container.** Use `git archive`: it writes the files as git stores
them (LF line endings, owner root, modes 664/775 with git's default `tar.umask`; the installer sets
the final modes) and leaves out `.git`. To include uncommitted and untracked (not ignored) changes
without touching the real index, archive a tree built with a temporary index:

```bash
tree=$(cd ../.. && idx="$(git rev-parse --git-dir)/ispc3-docker.index" && cp "$(git rev-parse --git-dir)/index" "$idx" \
  && GIT_INDEX_FILE="$idx" git add -A && GIT_INDEX_FILE="$idx" git write-tree; rm -f "$idx")
docker exec ispc3-test sh -c 'rm -rf /root/ispconfig3_src && mkdir -p /root/ispconfig3_src'
git -C ../.. -c core.autocrlf=false -c core.eol=lf archive --format=tar "$tree" | docker exec -i ispc3-test tar -x -C /root/ispconfig3_src
```

Committed state only:
`git -C ../.. -c core.autocrlf=false -c core.eol=lf archive --format=tar HEAD | docker exec -i ispc3-test tar -x -C /root/ispconfig3_src`.

The `-c` options matter where `core.autocrlf=true` is set (Git for Windows sets it system wide):
`git archive` applies it and writes CRLF files otherwise. Check after a copy:
`docker exec ispc3-test sh -c 'tr -cd "\r" < /usr/local/ispconfig/server/server.sh | wc -c'` must
print 0. Do not use `docker cp` of a checkout made on Windows (CRLF in `*.sh` and templates breaks
the server), and do not bind mount the checkout (the installer changes owners and modes). Cloning
inside the container also works (`git` is in the image):
`docker exec ispc3-test git clone -b develop https://git.ispconfig.org/ispconfig/ispconfig3.git /root/ispconfig3_src`.

**Run update.php non-interactively.** `update.php` reads the `[install]`, `[ssl_cert]`, `[expert]`
and `[update]` sections of an answer file and merges them (for a key in more than one section the
first section wins). Keep all four sections. A missing key falls back to a prompt, which reads an
empty answer (= the default) when stdin is not a terminal.

[`ispc3-auto.ini`](ispc3-auto.ini) is the answer file for a single server or master with Apache
(`http_server=nginx` for nginx). For a slave set `join_multiserver_setup=y`,
`install_ispconfig_web_interface=n`, `hostname` and `ssl_cert_common_name` to its FQDN and
`mysql_master_hostname` (both sections) to the FQDN of the master. The helper writes this file
itself, with the host name, web server and passwords of the container.

```bash
docker exec -i ispc3-test sh -c 'cat > /root/ispc3-auto.ini' < ispc3-auto.ini
docker exec ispc3-test sh -c 'cd /root/ispconfig3_src/install && php -q update.php --autoinstall=/root/ispc3-auto.ini' </dev/null 2>&1 | tee ispc3-logs/update.log
grep -q '^Update finished\.' ispc3-logs/update.log && echo UPDATE OK
docker exec ispc3-test grep ISPC_APP_VERSION /usr/local/ispconfig/server/lib/config.inc.php   # 3.3dev after an update from develop
```

- `update.php` must run from inside its `install` directory.
- It exits with 0 also when it stops with an error (`die()`), so check for `Update finished.`.
- `reconfigure_services=yes` writes the service configurations again from the templates of the
  working tree (Postfix, Dovecot, Apache/nginx, Pure-FTPd, BIND, ...), `reconfigure_crontab=yes` the
  root crontab. Websites, mail domains etc. are not rewritten by the update; change the record
  (panel, API) or use *Tools > Resync* in the panel to get them written by the new server code.
- `do_backup=no` saves time; `yes` writes `/usr/local/ispconfig` and `/etc` to `/var/backup/`.
- After the update the server side lives in `/usr/local/ispconfig/server/`, the panel in
  `/usr/local/ispconfig/interface/`. For a quick look at a change in a single PHP file you can also
  copy that file there, but only `update.php` is a real test of a change.
- `sync` copies only the files of `interface/` and `server/` that changed since the last `update` or
  `sync` (a few seconds): a changed file keeps its owner and mode, a new file gets the owner of its
  directory and mode 0750, a deleted file is removed. It refuses changes anywhere else (`install/`,
  the SQL schema, the installer templates, `interface/lib/config.inc.php`), they need `update`.

**Loop after each change:**

```bash
./ispc3-docker.sh update ispc3-test ../..     # copy the working tree + update.php (about 40 to 60 seconds)
./ispc3-docker.sh sync ispc3-test ../..       # or: only the changed files of interface/ and server/ (seconds)
./ispc3-docker.sh server ispc3-test           # process the datalog
# reproduce: panel/API action, then check configs and logs (section 5)
```

For a clean state, remove the container and start a new one from the saved image (section 6); that
takes seconds. Installing a working tree on a server without ISPConfig (`install.php` instead of
`update.php`) works with the same answer file
(`php -q install.php --autoinstall=/root/ispc3-auto.ini`; `[install]`, `[ssl_cert]` and `[expert]`
are used, the success line is `Installation completed.`); the slave of section 4 is installed that
way.

## 4. Multiserver (master and one slave)

**Not yet verified**: the commands of this section have not been run end to end with ISPConfig 3 in
this setup. Check each step when you use it and report what differs.

The production autoinstaller joins a slave only in interactive expert mode. The reproducible way:
the slave is a container whose system was prepared by the autoinstaller **without** ISPConfig
([`ai-system-only.php`](ai-system-only.php) stops the autoinstaller at the command that installs
ISPConfig), then ISPConfig 3 is installed there with `install.php` in expert mode, joining the
master over MySQL with the root account of the master's MariaDB. Both containers are on one Docker
network, and their FQDNs are network aliases, so they resolve each other through Docker's DNS.

```bash
./ispc3-docker.sh system debian12 apache                 # image ispc3-debian12:system-apache (add --use-php=8.2 to be faster)
./ispc3-docker.sh start ispc3-master server1.ispc3.test ispc3-debian12:apache -p 127.0.0.1:8080:8080
./ispc3-docker.sh start ispc3-slave1 slave1.ispc3.test ispc3-debian12:system-apache
./ispc3-docker.sh join ispc3-slave1 ispc3-master         # the release of the master; or: join ispc3-slave1 ispc3-master ../..
```

What `join` does (see the function `join` in `ispc3-docker.sh`):

1. Master: MariaDB listens on all addresses (the autoinstaller already comments out `bind-address`;
   `/etc/mysql/mariadb.conf.d/99-ispc3-test.cnf` makes it explicit) and `root@'%'` gets the test
   password with all privileges (the autoinstaller deletes all root accounts except localhost).
2. Slave: checks `mysql -h server1.ispc3.test -u root -pispc3root -e 'SELECT 1'`.
3. Slave: the ISPConfig 3 source in `/root/ispconfig3_src` (the release of the master from
   `https://www.ispconfig.org/downloads/ISPConfig-<version>.tar.gz`, or a git working tree).
4. Slave: `install.php --autoinstall=/root/ispc3-auto.ini` with `install_mode=expert`,
   `join_multiserver_setup=y`, `mysql_master_hostname=server1.ispc3.test`,
   `install_ispconfig_web_interface=n`. The installer registers the server in the master database
   (`server` table, new `server_id`), creates the MariaDB account `ispcsrv<server_id>` on the master
   for the slave and writes it to `$conf['dbmaster_*']` in `/usr/local/ispconfig/server/lib/config.inc.php`.
5. Slave: the steps the autoinstaller runs after `install.php`: one `server_php` row per installed
   PHP version (in the master database, then copied into the slave's local database), the
   PHP-FPM systemd drop-ins `ReadWritePaths=/usr/local/ispconfig/interface/temp`, Rspamd started.

To update both to a working tree: `./ispc3-docker.sh update ispc3-master ../..`, then the same for
`ispc3-slave1` (master first; on the slave `update.php` connects to the master with the
`mysql_master_*` keys).

**Checking the replication.** Changes in the panel or API are written to `sys_datalog` in the master
database; the `server.sh` of every server (root crontab, every minute) applies the entries for its
`server_id` (and `server_id = 0`) and stores the last applied `datalog_id` in `server.updated`.

```bash
./ispc3-docker.sh sql ispc3-master "SELECT server_id, server_name, mail_server, web_server, dns_server, db_server, updated FROM server"
./ispc3-docker.sh sql ispc3-master "SELECT datalog_id, server_id, dbtable, dbidx, action, status, error FROM sys_datalog ORDER BY datalog_id DESC LIMIT 10"
docker exec ispc3-master mysql -N -e "SELECT User, Host FROM mysql.user WHERE User LIKE 'ispcsrv%'"
docker exec ispc3-slave1 grep dbmaster /usr/local/ispconfig/server/lib/config.inc.php
./ispc3-docker.sh server ispc3-slave1          # runs server.sh on the slave until server.updated is current
```

Example: create a website on the slave with
`docker exec ispc3-master php /root/api-demo.php apiuser Api-Pass-123 web2.test <slave server_id>`
(section 5), run `./ispc3-docker.sh server ispc3-slave1`, then
`docker exec ispc3-slave1 ls /etc/apache2/sites-enabled/ /var/www/`.

## 5. Working with the test system

**Panel.** `https://127.0.0.1:8080/` from the host when the container was started with
`-p 127.0.0.1:8080:8080` (self-signed certificate), user `admin`, password `ispc3admin`. Without a
browser, a login with curl:

```bash
B=https://127.0.0.1:8080; CJ=ispc3-logs/cookies
curl -sk -c $CJ -b $CJ $B/login/ -o /dev/null                       # session cookie
curl -sk -c $CJ -b $CJ -o /dev/null -w '%{http_code} %{redirect_url}\n' -d 'username=admin&password=ispc3admin&s_mod=login&s_pg=index' $B/login/index.php
# success: 302 to .../index.php (otp.php with 2FA)     failure: 200, the login form with the error
curl -sk -b $CJ $B/dashboard/dashboard.php | grep -o 'Welcome admin'
```

Panel pages are `$B/<module>/<page>.php` with the same cookie (e.g. `sites/web_vhost_domain_list.php`).

Other ports (publish them with more `-p` options when needed): 80/443 websites, 25/465/587 SMTP,
143/993/110/995 IMAP/POP3, 4190 ManageSieve, 21 and 40110-40210 FTP, 53 DNS, 3306 MariaDB (on all
addresses), 8081 the apps vhost (HTTPS: phpMyAdmin `/phpmyadmin/`, Roundcube `/webmail/`, Rspamd
`/rspamd/`). UFW is installed but inactive after the install. Inside the Docker network every
container reaches the others by FQDN.

**Remote API.** Create a remote user with all functions (the same as *System > Remote Users* in the
panel), then call the JSON API (`https://<host>:8080/remote/json.php?<function>`, POST body JSON with
the parameter names of the PHP methods) or the SOAP API (`/remote/index.php`):

```bash
./ispc3-docker.sh api-user ispc3-test apiuser Api-Pass-123
curl -sk -X POST -d '{"username":"apiuser","password":"Api-Pass-123"}' 'https://127.0.0.1:8080/remote/json.php?login'
# {"code":"ok","message":"","response":"<session id>"}
docker cp api-demo.php ispc3-test:/root/api-demo.php
docker exec ispc3-test php /root/api-demo.php apiuser Api-Pass-123 web1.test
# {"client_id":"1","web_domain_id":"1","database_user_id":"1","database_id":"1","mail_domain_id":"1","mail_user_id":"1"}
./ispc3-docker.sh server ispc3-test
```

**PostgreSQL.** The images have no PostgreSQL. `./ispc3-docker.sh pg ispc3-test` installs it with the
pgsql extension of the CLI PHP into a running container; the PostgreSQL database tests skip without it
and enable PostgreSQL databases in the panel themselves.

[`api-demo.php`](api-demo.php) creates a client, a website with PHP-FPM, a database user and
database, and a mail domain with a mailbox (`php api-demo.php <remote user> <password> <domain>
[server_id] [url]`). More examples of every function are in
[`remoting_client/examples/`](../../remoting_client/examples/). The API is allowed by
`remote_api_allowed=yes` in `/usr/local/ispconfig/security/security_settings.ini` (off by default on new
installations and turned off by the update while there is no remote user; the image build and the
helper's `update` turn it on).

**server.sh and the cron jobs by hand.**

```bash
docker exec ispc3-test /usr/local/ispconfig/server/server.sh     # applies pending datalog entries
docker exec ispc3-test /usr/local/ispconfig/server/cron.sh       # the cron jobs that are due
docker exec ispc3-test sh -c 'cd /usr/local/ispconfig/server && php cron_debug.php --cronjob=100-monitor_disk_usage.inc.php'   # one job, now
docker exec ispc3-test ls /usr/local/ispconfig/server/lib/classes/cron.d/   # job names
docker exec ispc3-test crontab -l
```

`server.sh` prints `finished server.php.` (plus warnings such as
`setquota: Error getting quota information`, expected in a container).
`There is already an instance of server.php running` means the run of the crontab holds the lock
(`/usr/local/ispconfig/server/temp/.ispconfig_lock`); wait a few seconds and run it again (the
helper's `server` command does that). Debug output of one run: `server.sh --debug`. Permanently:
*System > Server Config > (server) > Server > Loglevel = Debug* (`loglevel` in the `[server]` section
of `server.config`); then the runs of the crontab log every step to `/var/log/ispconfig/ispconfig.log`.
`cron_debug.php` always logs at debug level.

**Waiting until the datalog has been processed** (single server, server_id 1):

```bash
until [ "$(docker exec ispc3-test mysql -N dbispconfig -e "SELECT (SELECT updated FROM server WHERE server_id = 1) >= (SELECT IFNULL(MAX(datalog_id), 0) FROM sys_datalog WHERE server_id IN (0, 1))")" = 1 ]; do
  docker exec ispc3-test /usr/local/ispconfig/server/server.sh; sleep 3
done
```

`./ispc3-docker.sh server <name>` does the same for any server (on a slave it asks the master
database with the slave's own account). Entries with `status = 'error'` and their `error` text in
`sys_datalog`, and `sys_log`, show what failed.

**Logs.**

| What | Where (in the container) |
|---|---|
| ISPConfig server side (server.sh, plugins) | `/var/log/ispconfig/ispconfig.log`, table `sys_log` (panel: *Monitor > System log*) |
| cron.sh / server.sh output from the crontab | `/var/log/ispconfig/cron.log` |
| install.php / update.php | `/var/log/ispconfig/install.log`, `/var/log/ispconfig/update.log`, the console output (the helper: `ispc3-logs/<name>-update.log`, `ispc3-logs/<name>-install.log`) |
| autoinstaller | `/root/ispconfig-install-log/setup-*.log` (the helper: `ispc3-logs/<build container>.log`) |
| websites | `/var/log/ispconfig/httpd/<domain>/` (`/var/www/<domain>/log`) |
| panel vhost | `/var/log/ispconfig/httpd/<fqdn>/`, `/var/log/apache2/error.log`; on Apache the panel runs with mod_fcgid and `php-cgi` of the system PHP (`/var/www/php-fcgi-scripts/ispconfig/.php-fcgi-starter`), on nginx with PHP-FPM (`/var/log/nginx/error.log`, `/var/log/php8.2-fpm.log`) |
| mail | `/var/log/mail.log` (rsyslog), `journalctl -u postfix@-`, `journalctl -u dovecot`, Rspamd `/var/log/rspamd/rspamd.log` |
| services | `journalctl -u <unit>`, `systemctl status <unit>`, `systemctl --failed` |

**What changed.** Configuration written by ISPConfig: `/etc/apache2/sites-available/<domain>.vhost`
(nginx: `/etc/nginx/sites-available/`), PHP-FPM pools `/etc/php/<v>/fpm/pool.d/web<N>.conf`, Postfix
`/etc/postfix/main.cf`, `master.cf`, `mysql-virtual_*.cf`, Dovecot `/etc/dovecot/dovecot.conf`, BIND
`/etc/bind/named.conf.local` and `/etc/bind/pri.<zone>`, Pure-FTPd `/etc/pure-ftpd/`, Rspamd
`/etc/rspamd/local.d/`, the crontab. ISPConfig keeps backups of overwritten files (`*~` or
`.../*.bak`; the update a copy in `/var/backup/` when `do_backup=yes`). To see all changes of a step,
snapshot `/etc` before and diff after:

```bash
docker exec ispc3-test sh -c 'rm -rf /root/etc.before && cp -a /etc /root/etc.before'
# ... action, server.sh ...
docker exec ispc3-test sh -c 'diff -ruN /root/etc.before /etc | head -n 200'
docker exec ispc3-test sh -c 'find /etc /var/www /usr/local/ispconfig -newer /root/etc.before -type f | head -n 100'
```

A container can also be compared with its image: `docker diff ispc3-test` (files added, changed or
deleted since it was started, outside volumes and tmpfs).

**Automated tests.** `./ispc3-docker.sh test` runs the test framework of this repository
(`tests/run.php`, `tests/lib/`, `tests/functional/`) inside a container:

```bash
./ispc3-docker.sh test ispc3-test                                  # tests/functional
./ispc3-docker.sh test ispc3-test --filter='smoke' --keep          # selected tests, keep their records
./ispc3-docker.sh test ispc3-test /path/to/more/tests              # tests/functional, then the *.test.php of each directory
```

It copies `tests/` (without `tests/docker/`) to `/root/ispc3-tests/` in the container, each extra
directory of the host to `/root/ispc3-tests/extra/<n>/`, and runs
`php /root/ispc3-tests/tests/run.php` there as root. The tests run against the ISPConfig installed
in the container, so run `update` first to test a working tree. They create and delete records, so
use them only on a disposable test container. See [`../README.md`](../README.md) for the tests
themselves.

## 6. Snapshots and reset

The autoinstaller run is the slow part; everything after it starts from a saved image.

```bash
docker stop -t 120 ispc3-build                      # clean shutdown of systemd and MariaDB
docker commit ispc3-build ispc3-debian12:apache     # the snapshot
docker rm -f ispc3-build
```

Rules:

- Commit a stopped container (a running MariaDB may leave a crashed table in the image).
- Volumes, `--tmpfs` mounts and `/etc/hosts`, `/etc/hostname`, `/etc/resolv.conf` are not part of
  an image. That is why the build container has no `/var/www` volume; a container started with
  `--mount type=volume,src=<name>-www,dst=/var/www` gets a new volume filled with the image's
  `/var/www` on first use.
- Start a container of the image with the same `--hostname` (here `server1.ispc3.test`).
- A snapshot of a modified test state works the same way (`docker stop` +
  `docker commit ispc3-test ispc3-debian12:mystate`), but the content of the `/var/www` volume is
  not in it.

Reset = remove the container and its volume, start a new one:

```bash
./ispc3-docker.sh rm ispc3-test
./ispc3-docker.sh start ispc3-test server1.ispc3.test ispc3-debian12:apache -p 127.0.0.1:8080:8080
```

(`start` also removes an existing container of the same name and its volume first.)

`start` waits for systemd, restarts services of timers that failed during the boot (a timer with
`Persistent=true` whose last run is older than the image fires at boot, e.g. `roundcube-cleandb`
before MariaDB is up) and writes the host name to `/etc/mailname`. The IP address in ISPConfig's
`server_ip` table stays the one of the build container; websites with IP `*` are not affected.

## 7. Cleanup

```bash
./ispc3-docker.sh rm ispc3-test ispc3-master ispc3-slave1   # containers + their /var/www volumes
docker rm -f ispc3-build 2>/dev/null
docker network rm ispc3-net
docker rmi ispc3-debian12:apache ispc3-debian12:nginx ispc3-debian12:system-apache ispc3-debian12:min 2>/dev/null
docker builder prune -f      # optional: the build cache
rm -rf ispc3-logs            # optional: the logs (they contain the test passwords)
```

ISPConfig sets the immutable flag on website directories. Docker can not delete such files, so
`docker rm -v` silently keeps a volume with websites and `docker volume rm` fails. The helper clears
the flag first; by hand:

```bash
docker run --rm --network none --cap-add LINUX_IMMUTABLE -v ispc3-test-www:/v --entrypoint chattr ispc3-debian12:min -R -i /v
docker volume rm ispc3-test-www
```

## 8. Pitfalls

- **Host name:** must be a FQDN with two dots, set with `--hostname` (Docker puts it into
  `/etc/hosts` with the container IP, so `hostname -f` works). Keep it identical for all
  containers of one image. In a multiserver setup add `--network-alias <fqdn>` on a user network.
  The helper builds images with `FQDN` (default `server1.ispc3.test`).
- **`get.ispconfig.org` needs a TTY:** `docker exec -t`, otherwise `cannot open /dev/?`.
- **Exit codes lie:** `ispconfig.ai.php`, `install.php` and `update.php` exit with 0 after errors.
  Check `Installation ready` (autoinstaller), `Installation completed.` (install.php),
  `Update finished.` (update.php) and no `Exception occurred`.
- **Answer files:** keep all four sections; a missing key falls back to the default only when stdin
  is not a terminal (use `</dev/null` and no `docker exec -i` or `-t` for `update.php`).
- **Admin password:** never use `admin`; the test password here is `ispc3admin`.
- **MariaDB root:** the autoinstaller sets a random password and removes all root accounts except
  localhost; root keeps the socket login (`docker exec <c> mysql` works without password).
  `post-install.sh` sets the known one in all three places; ISPConfig itself uses
  `server/lib/mysql_clientdb.conf`.
- **Postgrey** listens on `localhost`, which includes `::1`; in containers without IPv6 the bind
  fails and the service does not start (Postfix then defers mail). `post-install.sh` sets
  `--inet=127.0.0.1:10023`.
- **Postfix fails in the build container** (`postfix@-.service`: `bind 0.0.0.0 port 25: Address
  already in use`): `cron`, which the autoinstaller installs with its recommends, pulls in exim4,
  which starts, and the later switch to Postfix removes the package but the exim4 daemon keeps
  running until the container stops. The autoinstaller still reports `Installation ready`. After
  `docker commit` and a new container exim4 is gone and Postfix runs (25, 465, 587). Do not test
  mail in the build container.
- **Quota:** overlayfs and volumes have no quota, the quota units are masked (`--no-quota`);
  website and mailbox quotas are not enforced, `setquota` errors in the logs are expected.
- **ClamAV** is masked (about 1 GB RAM and a signature download on first start); Rspamd runs without
  virus scanning. To test it:
  `systemctl unmask clamav-daemon clamav-freshclam && systemctl start clamav-freshclam clamav-daemon`.
- **Time sync, kernel modules, udev** do not exist in a container (masked units).
- **IPv6:** containers have no global IPv6 address; features that need one can not be tested.
- **Let's Encrypt** is impossible: `*.ispc3.test` is not public. The installer requests a
  certificate only when the host name resolves publicly to the server, otherwise it creates a
  self-signed one (also for the panel) and does not need network access for acme.sh.
- **Mail delivery** to the outside does not work; local delivery (`sendmail`, `swaks` if installed,
  `doveadm`) works.
- **Docker port publishing bypasses UFW** of the container; a published port stays reachable.
- **IP addresses** come from the Docker network and change when a container is recreated.
- **Timers at boot:** see section 6 (`roundcube-cleandb` and similar fail once; `start` restarts them).
- **redis-server** needs `PrivateUsers=false` without `--privileged` (drop-in in the image).
- **resolvconf** must not replace `/etc/resolv.conf` (a bind mount of Docker): preseeded in the image.
- **policy-rc.d:** the Debian image blocks service starts in package scripts; the image removes it,
  as a server would not have it.
- **Docker Hub rate limits / mirrors:** the build pulls `debian:12` from Docker Hub; on `429 Too
  Many Requests` use `--build-arg BASE_IMAGE=mirror.gcr.io/library/debian:12`. A failing third party
  repository (sury, rspamd) stops the autoinstaller; run it again in a new container.
- **CRLF:** `git archive` converts LF to CRLF when `core.autocrlf=true` is configured (Git for
  Windows does that system wide); always use `git -c core.autocrlf=false -c core.eol=lf archive`.
  The files of this directory must have LF line endings as well (`.gitattributes` forces `eol=lf`).
- **Windows hosts:** never copy a Windows checkout into the container (CRLF); use `git archive`. In
  Git Bash set `MSYS_NO_PATHCONV=1` for `docker exec` with Linux paths (the helper does).
- **Time:** the autoinstaller run takes 9 to 40 minutes, most of it for the PHP packages;
  `--use-php=8.2` shortens it.
- **Same machine id and SSH host keys** in all containers of an image (irrelevant for tests).
- **Disk:** each installed image is about 3.2 GB; remove old images and run `docker builder prune`
  now and then.

## 9. Resources

- ISPConfig autoinstaller: `https://get.ispconfig.org`, tarball
  `https://www.ispconfig.org/downloads/ispconfig-ai.tar.gz` (rebuilt regularly).
- HowtoForge: "Perfect Server Automated ISPConfig 3 Installation" (the autoinstaller options used here).
- Answer file reference: [`docs/autoinstall_samples/`](../../docs/autoinstall_samples/) in this
  repository and the comments at the top of `install/update.php`.
- Remote API examples: [`remoting_client/examples/`](../../remoting_client/examples/).
- Security settings (`remote_api_allowed` and others): [`security/README.txt`](../../security/README.txt).
- ISPConfig 3 repository and issue tracker: `https://git.ispconfig.org/ispconfig/ispconfig3`.
