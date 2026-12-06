# Repository instructions

- English is the default language for the repository.
- Write code comments, documentation, commit messages, issues, and pull requests in English.
- Use other languages only for explicitly requested localization work or designated localization files.
- Keep the pull request template and other default repository content in English.
- Follow existing project conventions and make only the changes required for the task.

## Development environment (Vagrant)

The repository ships a Vagrant dev VM; `Vagrantfile` syncs the repo root to
`/vagrant` and forwards web/phpMyAdmin to host port 8080 and the database
server (MariaDB) to host port 13306. The guest is provisioned by
`development/vagrant/scripts/install.sh`; see `development/README.md` for
setup details.

- Databases in the guest: `ilch2` (app) and `ilch2test` (test suite);
  user `root`/`root` has access to both.
- Test suite config: `tests/config.php` — `localhost`, `root`/`root`,
  database `ilch2test`, no prefix.
- Full test suite from the guest:
  `vagrant ssh -c "cd /vagrant/tests && ../vendor/bin/phpunit"`
- Single test class (from `tests/`):
  `vagrant ssh -c "cd /vagrant/tests && phpunit libraries/ilch/Database/Mysql/SelectTest.php"`
- Code style: PSR-12 via `phpcs.xml` at the repo root. Check changed files:
  `vagrant ssh -c "cd /vagrant && phpcs ./application/libraries/Ilch/Database/Mysql/Select.php"`
- PHP version compatibility: the floor is defined in `composer.json`
  (`"php"` in `require`). Check changed code against that floor:
  `phpcs -p ./path --standard=PHPCompatibility --report=summary --runtime-set testVersion <floor>-`
  (PHPCS 4 requires the two-token form `--runtime-set testVersion <value>`.)
- Query the guest database directly (e.g. to inspect fixture data or
  debug live tests): `vagrant ssh -c "mysql -uroot -proot ilch2test -e 'SHOW TABLES;'"`
- Verification gate for changes: full guest suite green, phpcs (PSR-12) clean on
  every changed file, PHPCompatibility clean on every changed file
  (`testVersion` = PHP floor from `composer.json`), CI green.
