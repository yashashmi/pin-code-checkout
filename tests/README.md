# Running the test suite

The PHPUnit suite uses the WordPress test library and a dedicated MySQL or MariaDB test database. Do not point it at the WordPress Studio site's SQLite database or any database containing site data. The installer can recreate an existing database if run without its skip-database-creation flag.

## Requirements

- PHP 8.1 or newer with the extensions required by PHPUnit and WordPress.
- Composer.
- MySQL or MariaDB, with a disposable test database and credentials.
- Bash, Subversion, and the download/archive utilities used by `bin/install-wp-tests.sh`.

## Setup and run

From the plugin directory, install the development dependencies and configure the WordPress test library. Replace the database username and password with credentials for the dedicated test database:

```bash
composer install
bash bin/install-wp-tests.sh wordpress_tests <test-user> <test-password> 127.0.0.1 latest true
composer test
```

The final `true` tells the installer not to create or recreate the database. Create the empty `wordpress_tests` database yourself before running the installer.

`WP_TESTS_DIR` can be set if the WordPress test library should live somewhere other than the default temporary directory. `phpunit.xml.dist` points the WordPress bootstrap to the PHPUnit Polyfills installed by Composer.

## WordPress Studio

Use Studio separately for smoke checks against the local SQLite site. The PHPUnit integration suite uses its own MySQL/MariaDB database and must not run against the Studio site's database.
