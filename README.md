# Folio

Folio is a shared book catalogue built with PHP, MySQL, and Twig. Visitors can browse and search without an account. Registered users can add books, then edit or delete only records they own. Reading status and ratings belong to each catalogue record, not to a separate private reading list.

**School deployment is pending.** The school hostname and account were supplied, but SFTP failed before authentication; no account path or live assessment URL has been verified. The instructions below are not evidence that the application has been deployed or tested on mi-linux.

## Requirements

Use PHP **8.1 or newer**, with `pdo_mysql` and `mbstring`, and an existing MySQL **8** database. MariaDB is likely compatible, but compatibility has not been verified. Both the command-line and web-server PHP installations need the required extensions.

Twig 3 and its dependencies are installed in the included `vendor/` directory. `composer.lock` pins Twig to `v3.31.1`. Composer is needed only to restore dependencies if `vendor/` is missing; use `composer install --no-dev --prefer-dist`, not `composer update`.

## Local setup

Run commands from the project root. Create a dedicated local database and database user using your own MySQL administration tool, then create the private configuration:

```bash
cp config/config.example.php config/config.local.php
```

Edit `config/config.local.php` with your database host, port, database name, username, and password. For the isolated HTTP localhost server below, use:

```php
'base_path' => '',
'secure_cookies' => false,
```

Never publish this file or put its real credentials in a submission. `app/bootstrap.php` requires it; the example alone is not sufficient.

Install the schema and optional starter catalogue:

```bash
php bin/setup.php --seed
php -S 127.0.0.1:3000 -t public public/router.php
```

Open [the local catalogue](http://127.0.0.1:3000). The setup command uses `CREATE TABLE IF NOT EXISTS` and does not delete existing data. It is not a migration tool; back up an existing database before changing its structure. Seeding is skipped if any books already exist. On an empty catalogue it creates 18 sample records, including three Sci-Fi books published in 2023.

The seed account is `curator@example.invalid`, with an unknown random password. There are **no default login credentials**. To edit the sample books, run this interactively in a trusted terminal and choose your own password:

```bash
php bin/curator-password.php
```

The script attempts to hide terminal input using `stty`; if the host disables that facility, check that input is not echoed before entering a secret. Passwords must be 12–72 bytes. Alternatively, register a normal account through the interface and demonstrate CRUD using books you create yourself. A normal account cannot edit the curator's books.

For a local HTTPS preview, the development command is:

```bash
FOLIO_PREVIEW=1 php -S 127.0.0.1:3000 -t public public/router.php
```

This mode enables embedded-session cookies and adjusts framing restrictions. It is not intended for ordinary HTTP localhost use or production. Omit `FOLIO_PREVIEW` on the school server and use `secure_cookies => true` with HTTPS.

## Using the catalogue

Search title or author with `q`; combine `genre`, `year`, and `status` filters. Supported server sort values are `newest`, `title`, `year`, and `rating`. Results are paginated in groups of nine. A clean seeded catalogue returns three records for `genre=Sci-Fi&year=2023` when other filters are empty. This sample query was also verified by the local regression suite.

Registration signs the new user in and opens the add-book form. The server requires title, author, genre, publication year, description, reading status, and cover colour. ISBN and rating can be left blank. Server validation is authoritative even if a browser label or constraint is more permissive.

## Code map and security

`public/index.php` is the front controller. `app/bootstrap.php` loads the private configuration, starts the session, establishes PDO, and configures Twig. `app/helpers.php` contains URL helpers, authentication checks, CSRF and one-time CAPTCHA verification, rate limiting, and field validation. `app/BookRepository.php` contains catalogue queries and CRUD. `database/schema.sql` defines users, books, and rate-limit storage. `templates/` supplies the server-rendered pages, including a shared CAPTCHA partial; `public/assets/` supplies styles, scripts, and the local font.

State-changing POST actions verify a session CSRF token. Login and registration also require a server-checked arithmetic challenge stored in the session, consumed once, and expired after ten minutes; a hidden honeypot field rejects simple automated submissions. This low-friction challenge is not a substitute for a managed CAPTCHA or a guarantee against sophisticated bots. Edit and delete routes check ownership, and their SQL statements also require `user_id` as defence in depth. PDO uses native prepared statements; SQL sort fragments come from a fixed allowlist. Twig HTML autoescaping and autocomplete rendering with `textContent` keep user data out of executable markup. These mechanisms should be explained and tested, not treated as a guarantee of complete security.

## Deployment, presentation, and submission

Follow [the mi-linux deployment guide](docs/MI_LINUX_DEPLOYMENT.md), preferably with private application files outside the web root. Use [the presentation guide](docs/PRESENTATION_GUIDE.md) to connect each demonstration to its implementation. [GitHub findings and third-party attribution](docs/GITHUB_FINDINGS.md) distinguish contextual student repositories from licensed dependencies actually used.

The testing report is supplied separately. Local regression results: 43/43 HTTP checks and 7/7 focused password checks passed on 4 December 2026; see the separate report for scope and limitations. Before submission, inspect the final ZIP: include application source, `public/`, the configuration example, `composer.json`, `composer.lock`, `vendor/`, schema, tests, guides, and dependency/font licences. Exclude `config/config.local.php`, `.git/`, passwords, database dumps containing private data, logs, screenshots, and temporary test artifacts. Keep the security report as a separate, unzipped submission item when required by the assessment. Inspect the archive rather than assuming an exclusion command worked.

Twig is BSD-3-Clause licensed; bundled Symfony support packages are MIT licensed. Libre Baskerville is SIL OFL 1.1 licensed. Retain the licence files in `vendor/` and `public/assets/fonts/OFL.txt` when distributing the project.

## Optional container recipe

`Dockerfile` is an optional Apache/PHP packaging recipe and was not built or deployed during this task. The school-server instructions do not require Docker. A container needs a private read-only runtime mount at `/var/www/html/config/config.local.php` and reachable MySQL before its catalogue health path can succeed. No database credentials are baked into the image.
