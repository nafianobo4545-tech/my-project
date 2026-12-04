# Folio frontend notes

## Files and visual direction

`templates/*.twig`, `public/assets/style.css`, `public/assets/app.js`, and `public/assets/favicon.svg` implement the **Literary Ledger** design. The palette uses warm ivory `#F3EFE5`, forest green `#234C3B`, quiet olive rules, and five original typographic cover palettes. Covers, decorative books, icons, and the favicon are local HTML/CSS/SVG; there are no remote artwork URLs. `_macros.twig` shares icons and cover markup across pages.

Libre Baskerville is loaded by CSS `@font-face` from `fonts/baskerville.ttf`, relative to `/assets/style.css`, so it also works under a subdirectory base. The font file is supplied by the parent/backend integration. Georgia is the fallback.

## Backend integration

All application routes use `{{ base }}/index.php?page=…`; pagination uses the supplied `pagination[].url`. Catalogue filters submit `q`, `genre`, `year`, `status`, `sort`, and `page=catalogue` with GET. Sort values are `newest`, `title`, `year`, and `rating`; page-number links use `p` with the supplied `query_suffix` (no initial ampersand; the template supplies the separator).

Create/edit forms POST all specified book fields, plus `csrf`. Genre is a required native select restricted to the server-supplied genre list. Required fields mirror server limits: title 1–180, author 1–120, description 1–4000 characters, and year 1000–2100. ISBN is optional with checksum validation on the server. The five cover values are `forest`, `rust`, `blue`, `gold`, and `plum`. Detail edit/delete controls depend on `can_edit`. The global Add links point to login when signed out and create when signed in. The account Sign out control uses a POST form to `page=logout` with `csrf`.

Login and registration post the requested field names. For repopulation, authentication templates accept optional top-level `email` / `name` strings and an `errors` map; unset optional values are handled. Passwords are never repopulated. Registration requires at least 12 characters in both password inputs, with a browser maximum of 72 characters. The hint explains the authoritative server policy is 12–72 bytes (the browser character limit is only an approximation). Deletion is a separate confirmation page posting `csrf` and `confirmed=1`, with a prominent non-destructive cancel link. Server validation and authorization remain authoritative.

Twig autoescaping is retained throughout: no `raw` filter is used. Server text is not inserted into executable scripts, styles, or SVG path attributes. Cover palette classes are allowlisted by the macro. The description preserves line breaks using CSS, not unescaped HTML. Flash types are allowlisted into presentation classes.

## Progressive enhancement and accessibility

Core browsing, filters, pagination, authentication, creation/editing, and deletion are standard links/forms and do not require JavaScript. Filters submit only when the reader presses Search or Apply; selecting a filter never unexpectedly navigates away. Mobile navigation remains visible without JS and becomes a labelled disclosure when JS is available.

Autocomplete requires two characters, debounces for 240 ms, aborts older requests, and rejects stale responses. It reads `{suggestions:[{id,title,author}]}` from the supplied endpoint. Suggestions are real buttons built with `createElement` and `textContent`, never `innerHTML`. The combobox/listbox supports Arrow Up/Down, Escape, Enter, Tab, pointer selection, IME input, and ARIA active/expanded state. Failed requests leave ordinary search available.

Other enhancements are dismissible flash messages and password visibility toggles. Native constraints, associated labels, field error messages, an error summary, skip link, visible focus, reduced-motion handling, and print rules are included. Cards use three columns on desktop, two on tablet, and one below 540 px. The signed-in user block, long titles/names, empty results, unrated books, missing descriptions/ISBNs, and public read-only details are accommodated.

No backend, database, config, Composer, or test files are changed by the frontend work. No commit is created.

## Frontend verification

All ten Twig files pass parsing. Catalogue, detail, create/edit, authentication, deletion, About, and error templates also render under Twig strict-variable mode with escaped hostile text and a `/~reader/folio` base; signed-in catalogue/detail/edit contexts render too. `node --check public/assets/app.js` passes. Actual local catalogue, page two, detail, About, login, and register routes return HTTP 200. The live 1280 px catalogue was inspected in-browser: three columns, no horizontal overflow, Libre Baskerville loaded, and autocomplete returned a real Pride and Prejudice suggestion with expanded ARIA state. These checks supplement, and do not replace, backend security tests or full cross-browser/device testing.
