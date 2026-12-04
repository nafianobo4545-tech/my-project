# Presentation guide

Demonstrate the application and explain the code that makes each action work. The assessment transcript warns against copying without understanding; this guide is a rehearsal aid, not a substitute for learning the implementation or a guarantee of marks. Follow the current assessment brief for timing and submission rules.

## Prepare a repeatable demonstration

Use the verified school HTTPS URL only after deployment has actually been checked. If it remains unavailable, explicitly identify the demonstration as local or preview; do not claim it is hosted on mi-linux. Follow [the setup instructions](../README.md) and [deployment guide](MI_LINUX_DEPLOYMENT.md).

Prepare a normal account and a disposable book for CRUD. Do not show passwords or `config/config.local.php`. If you need to edit sample books, deliberately set the curator password with `php bin/curator-password.php`; there are no default credentials. A new normal account cannot edit curator-owned samples.

Keep the separate testing report available. Present only recorded results with their environment and date. The following walkthrough describes intended behaviour and source mechanisms, not tests already passed.

## 1. Browse and filter as a visitor

Start signed out. Open the catalogue, follow a book card, and show that public reading does not require authentication. Search for a title or author. Combine genre `Sci-Fi` and year `2023`, leaving the other filters empty. On the unchanged seed data, the three relevant records are *The Terraformers*, *Translation State*, and *Some Desperate Glory*. Clear the filters and demonstrate a supported sort, such as Title A–Z.

Explain `templates/catalogue.twig` as the GET form and results view, and `public/index.php` as the controller reading `q`, `genre`, `year`, `status`, `sort`, and page number `p`. `BookRepository::search()` in `app/BookRepository.php` combines active filters with `AND`, binds their values, and retrieves nine books per page. Its count query determines pagination. Sort expressions are fixed literals; the server supports `newest`, `title`, `year`, and `rating`, not arbitrary SQL supplied by the browser.

For autocomplete, connect `public/assets/app.js` to the `page=autocomplete` GET branch and `BookRepository::autocomplete()`. The endpoint returns up to six title/author suggestions after at least two characters. Explain why inserting returned text through `textContent`, rather than HTML parsing, matters. Core search submits a normal GET form, so it is not dependent on autocomplete.

## 2. Register and add a book

Register with a unique demonstration email, name, and a 12–72-byte password, then solve the visible one-time arithmetic question. Registration signs the account in and redirects to the create form. Add a disposable book with title, author, an allowed genre, year from 1000–2100, description, status, and cover colour. Leave ISBN and rating blank if they are not needed.

Open `templates/register.twig` and `templates/form.twig` to show forms, labels, error rendering, and hidden CSRF fields. Then show the registration and create branches in `public/index.php`. `password_hash()` stores a hash rather than the password; session ID and CSRF token are renewed after authentication. `requireUser()` in `app/helpers.php` gates write routes. `validateBook()` is the authoritative validation layer: descriptions are required by the server, and browser input constraints do not replace server checks.

`BookRepository::create()` inserts the validated values and the authenticated user's ID. The owner ID does not come from a user-editable form field. `database/schema.sql` links `books.user_id` to `users.id` with a foreign key and stores unique email addresses.

## 3. Read, edit, and delete your record

Open the newly created book and point out its owner. Edit its reading status or description, save, and return to the detail page. Show the delete confirmation, cancel once, then confirm deletion of the disposable record.

Connect the detail view to `templates/book.twig`, create/edit to `templates/form.twig`, and the final confirmation to `templates/delete.twig`. In `public/index.php`, editing and deletion first authenticate the user, load the record, and compare its `user_id` with the logged-in user. The repository adds `WHERE id=? AND user_id=?` to update and delete queries. Explain this as defence in depth: hiding an Edit button is not authorization, and SQL still limits the write to the owner.

Deletion is not triggered by simply visiting a URL. The POST requires the CSRF token and `confirmed=1`. Successful writes use a 303 redirect and flash message, reducing accidental duplicate submissions on refresh.

## 4. Explain security using concrete examples

Show `checkCsrf()` in `app/helpers.php`: it requires POST and compares the submitted token with the session token using `hash_equals()`. Trace its use for create, edit, delete, registration, login, and logout. Also show `issueHumanCheck()` and `verifyHumanCheck()`: the arithmetic answer is session-bound, expires, and is consumed once; the hidden honeypot must remain blank. Explain that this is a basic coursework CAPTCHA, not a robust anti-bot service. Read-only routes reject POST instead of changing data.

Show PDO construction in `app/bootstrap.php`, including `PDO::ATTR_EMULATE_PREPARES => false`. Explain bound values in the repository and the separate sort allowlist. Show Twig's `autoescape => 'html'` setting and a user-controlled title rendered in a template. Relate that to safe DOM text insertion in autocomplete; do not claim that one mechanism alone prevents every possible attack.

Explain strict cookie-based sessions, Secure cookies on production HTTPS, HttpOnly, SameSite Lax, session renewal after authentication, and the inactivity timeout. Rate limits use database counters keyed by action and IP, not just one browser's session. Shared campus IP addresses can therefore affect multiple users. Public errors avoid exposing raw database details, while server logs remain private.

If demonstrating rejection cases, use a disposable test environment and document the actual response. For example, a second account should receive a 403 when requesting another owner's edit/delete route. Do not damage a shared catalogue or call an expected result a verified pass without evidence.

## 5. Describe deployment and provenance honestly

Explain the recommended private `~/folio` project with only `index.php`, `.htaccess`, and assets copied to the confirmed public folder. Point to the `FOLIO_ROOT`/private-path resolution in `public/index.php`. `config.local.php` and `vendor/` remain private. The PHP built-in server and `public/router.php` are development tools, not production hosting.

Use [GitHub findings](GITHUB_FINDINGS.md) to distinguish contextual repositories from dependencies. The student repositories were relevant to the module search, not confirmed official solutions to this exact assessment, and their student code was not reused. Twig and Libre Baskerville are third-party components with retained licences.

Finish by separating demonstrated features, recorded test results, and remaining work. Mention a pending school URL or unverified MariaDB compatibility if applicable. Be ready to explain why the repository checks ownership even after the controller has already done so, why placeholders cannot bind SQL identifiers, and why production should not expose the complete project.
