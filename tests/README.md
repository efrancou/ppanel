# ISPConfig 3 tests

End-to-end tests of a running ISPConfig 3 server: they use the panel and the remote API like a user, run
`server.sh` and check the result on the server (configuration files, services, logins).

**Only run them on a disposable test server.** They run as root, create and delete clients, websites,
mailboxes and other records, and change the database directly.

- `run.php`: the test runner
- `lib/`: the framework (plain PHP, no dependencies; PHP 7.4 or newer with curl, mysqli, dom)
- `functional/`: the tests, `*.test.php`, run in file name order
- `docker/`: Docker containers with a complete ISPConfig server for the tests, see [docker/README.md](docker/README.md)

## Running the tests

With the Docker test system (from `tests/docker/`):

```bash
./ispc3-docker.sh update ispc3-test ../..          # install the working tree on the test server
./ispc3-docker.sh test ispc3-test                  # run tests/functional in the container
./ispc3-docker.sh test ispc3-test --filter=mail    # only tests whose "file: name" matches the regex
./ispc3-docker.sh test ispc3-test ../../my-tests   # tests/functional plus the *.test.php files of another directory
```

`test` copies the current `tests/` directory into the container, so changed tests do not need an `update`.

While the tests run, `test` takes the `server.sh` and `cron.sh` lines out of the root crontab of the container
and puts them back afterwards, so `processDatalog()` does not wait for a cron run that holds the lock.
`./ispc3-docker.sh sync ispc3-test ../..` installs only the changed files of `interface/` and `server/` (see
[docker/README.md](docker/README.md)).

On any other ISPConfig test server, as root:

```bash
php tests/run.php [--filter=<regex>] [--keep] [<test file or directory>...]
```

`--keep` skips the cleanup, so the records of a failed test can be inspected. Exit code 0 means all tests
passed. Settings come from environment variables:

| Variable | Default |
|---|---|
| `ISPC_URL` | `https://localhost:8080` (panel and remote API) |
| `ISPC_ADMIN_USER` | `admin` |
| `ISPC_ADMIN_PASSWORD` | `ispc3admin` (the password of the Docker test system) |
| `ISPC_DIR` | `/usr/local/ispconfig` |
| `ISPC_TEST_VERBOSE` | empty; `1` lists the PHP warnings and notices that tests only count |

The database is accessed with the credentials of `server/lib/config.inc.php`.

## Writing tests

A test file registers tests with `test()`. Each test gets a fresh `TestContext`:

```php
<?php
test('a client can create a website', function (TestContext $t) {
	$client = $t->createClient();                     // remote API, deleted after the test
	$web = $t->createWebsite($client);
	$t->processDatalog();                             // server.sh until the change is applied
	$t->shOk('test -d '.escapeshellarg($web['document_root'].'/web'));

	$panel = $t->panel($client['username'], $client['password']);
	$r = $panel->submitForm('sites/web_vhost_domain_edit.php', $web['domain_id'], array('php' => 'no'));
	$t->assertEquals(302, $r->status, 'saved: '.$r->formErrors());
});
```

`TestContext` (`lib/bootstrap.php`):

- assertions: `assertTrue`, `assertFalse`, `assertEquals`, `assertContains`, `assertNotContains`, `fail`, `skip`
- `uid($prefix)`: a unique name part for this test, use it for all names (domains, users)
- `cleanup($fn)`: runs after the test, also when it failed (last registered first)
- `sh($cmd)` / `shOk($cmd)`: shell commands on the server
- `sql($query, ...)`, `sqlRow()`, `sqlValue()`: queries on the ISPConfig database, `?` placeholders
- `processDatalog()`: runs `server.sh` until all changes are applied, fails on datalog errors of the test
- `panel($user, $password)`: a logged-in `PanelClient` (admin without arguments)
- `api()`: a `RemoteApiClient` of a temporary remote user with all functions; `call($function, $params)`
- fixtures: `createClient($params)`, `createWebsite($client, $params)`

`PanelClient` (`lib/panel.php`): `get()`, `post()`, `submitForm($path, $id, $fields, $tab)` (loads a form,
keeps its values and CSRF token, changes `$fields` and saves it as the browser does; success is a 302),
`deleteFromList($list_path, $del_path, $id)`. `PanelResponse` has `status`, `body`, `location()`,
`formErrors()` and `phpErrors()`.

Rules: a test creates what it needs and leaves nothing behind (use the fixtures and `cleanup()`), does not
depend on other tests, and does not change global settings without restoring them. Failed panel logins count
towards the login lock of the IP address; a test that logs in with a wrong password removes its entries
from `attempts_login`.
