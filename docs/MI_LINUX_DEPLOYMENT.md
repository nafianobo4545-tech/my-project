# mi-linux deployment

**Deployment has not been completed or verified.** The student's actual account, school hostname, public directory, PHP configuration, and final HTTPS URL must be confirmed with the school's current hosting instructions. `STUDENT`, `/home/STUDENT`, and `~/public_html` below are placeholders, not claims about mi-linux's real configuration.

## Confirm the hosting environment

Before uploading, confirm the account's absolute home path, the directory mapped to its public URL, the HTTPS origin, and how PHP can read private files. Confirm PHP 8.1+, `pdo_mysql`, and `mbstring` for both web requests and CLI. Confirm the assigned MySQL host, port, database name, username, and import privileges. Use MySQL 8; MariaDB is likely compatible but has not been verified.

If shell access is available, these commands help inspect the CLI environment:

```bash
pwd
php -v
php -m
```

CLI output does not establish the version or extensions used by Apache. Ask the host how to confirm web PHP without leaving an exposed `phpinfo()` page. Do not guess a hostname or construct a final assessment URL until the account mapping is known.

## Recommended: private project and public entry point

Keep the complete project at a private location such as `~/folio`. Copy only the public entry point, public Apache file, and assets into the confirmed public directory, for example:

```text
/home/STUDENT/folio/                  complete project, outside the web root
/home/STUDENT/public_html/folio/
    index.php
    .htaccess
    assets/
```

Do not copy `router.php` into production. Do not expose `config/`, `app/`, `bin/`, `database/`, `templates/`, `vendor/`, `.git/`, tests, or reports. The full private project may retain its development router; it must not be served publicly.

For the illustrative layout above, copying can be done from the private project after verifying both paths:

```bash
mkdir -p "$HOME/public_html/folio"
cp public/index.php public/.htaccess "$HOME/public_html/folio/"
cp -R public/assets "$HOME/public_html/folio/"
```

Use a clean target or inspect it for stale files from earlier uploads. The commands do not remove old files. On an SFTP client, enable display of hidden files so `.htaccess` is included.

The copied `index.php` must know where the private application is. Its current resolution is:

```php
$projectRoot = getenv('FOLIO_ROOT') ?: dirname(__DIR__);
```

If the host supports a persistent PHP environment variable, set `FOLIO_ROOT` to the verified private project path. A variable exported only in an SSH shell does not automatically reach Apache. Otherwise, change the fallback **in the public copy** to the absolute private path:

```php
$projectRoot = getenv('FOLIO_ROOT') ?: '/home/STUDENT/folio';
```

Replace that example with the real path. Keep the private project complete so bootstrap can load `vendor/`, templates, and configuration relative to it. Reapply the public-copy path setting after future uploads. Apache serves `index.php` directly; do not run the PHP development server or configure its router in production.

## Private configuration and database

In the private project root:

```bash
cp config/config.example.php config/config.local.php
```

Edit the database values using the assigned account credentials. Set `secure_cookies` to `true` and use HTTPS. `base_path` is the public URL path, not a filesystem path, and has no trailing slash:

- At an origin's document root, use `''`.
- For the illustrated split deployment with a confirmed URL path `/~STUDENT/folio`, use `'/~STUDENT/folio'`.
- For the whole-project alternative below, use `'/~STUDENT/folio/public'` if that is the confirmed URL path.

Keep `config.local.php` private. Set permissions according to the school's PHP execution identity: PHP must be able to read required files, but credentials must not be readable by unrelated users. Do not use `chmod 777`. If private reads fail because of permissions or `open_basedir`, ask the host for the supported secure layout rather than moving secrets into the web root.

With CLI access, run from the private project:

```bash
php bin/setup.php --seed
```

This imports `database/schema.sql` into the configured, existing database. It does not issue `CREATE DATABASE` or delete existing records. Back up an existing database first; `CREATE TABLE IF NOT EXISTS` does not upgrade an incompatible old schema. Seeding only occurs if the books table is empty.

The 18 seed books belong to `curator@example.invalid`, whose initial password is unknown and random. To edit them, run `php bin/curator-password.php` in a trusted interactive terminal and choose your own 12–72-byte password. The script attempts hidden input; verify that the host supports it. Do not put a password in a command, URL, README, screenshot, or submitted archive. Normal registration works independently and allows editing only the new user's own books.

### phpMyAdmin alternative

Select the already assigned student database in phpMyAdmin, choose Import, and upload `database/schema.sql`. The schema contains no `CREATE DATABASE` statement. Check that `users`, `books`, and `rate_limits` exist after import. Do not import into a database used by another application with conflicting table names.

Schema import alone does not create sample books. An optional `database/seed.sql` is included for SFTP-only deployment: import it only into empty `users` and `books` tables after the schema. It contains 18 books and a curator account with an unknown random password hash, not a usable default password. Do not import it over existing records. Alternatively register a normal account and add demonstration books through the application. Editing curator seed records requires an intentionally configured curator password through the CLI; newly registered accounts can edit their own books.

## Conditional alternative: whole project in the public directory

Only use this option if the school supports and enforces the repository root `.htaccess` rules. Uploading the whole project to `~/public_html/folio` would make the application URL path `/~STUDENT/folio/public` in the illustrative account mapping. Leave `index.php`'s `dirname(__DIR__)` fallback intact for this layout.

The root `.htaccess` depends on Apache rewrite support and permitted overrides to deny `app`, `bin`, `config`, `database`, `docs`, `templates`, `tests`, and `vendor`, as well as selected root metadata. The public `.htaccess` sets the directory index and denies hidden files and the development router. These files are not a security boundary if the server ignores them.

**Verify denial before uploading real secrets.** Check representative requests to `/folio/config/config.local.php`, `/folio/vendor/autoload.php`, `/folio/database/schema.sql`, `/folio/templates/base.twig`, `/folio/composer.lock`, and `/folio/.git/config` under the confirmed account URL. They must not return contents or execute normally. A blank 200 response from a PHP file does not establish protection; verify an explicit denial or server-level exclusion. Check directory listings as well. If overrides or rewrite enforcement cannot be established, use the split deployment or obtain a server-managed private layout. Do not leave the whole repository publicly reachable.

## Acceptance checks and troubleshooting

With `FOLIO_PREVIEW` omitted, check HTTPS navigation, local assets, registration, login, logout, search, and CRUD on a record owned by your test account. Verify a second account cannot edit or delete that record. Use a disposable record for deletion. On an unchanged seeded catalogue, Sci-Fi plus 2023 should select three books; additional filters or edited data change that count.

Check that session cookies are Secure and HttpOnly and that private paths cannot be fetched. Record actual outcomes in the separate testing report. These are checks to perform, not reported passes.

A “not configured” response means the private configuration was not found. A database-unavailable response requires checking credentials, host/port, grants, schema, and private server logs. Missing assets or incorrect redirects usually indicate an incorrect `base_path`. Repeated login loss can indicate HTTP with Secure cookies, an incorrect cookie path, or preview configuration left enabled. A 500 after uploading `.htaccess` can indicate unsupported directives; consult school support rather than simply removing the protection.

After the checks, record the real HTTPS URL and deployment date in the submission. Until then, describe school hosting as pending and keep preview/local URLs clearly separate from the assessment URL.
