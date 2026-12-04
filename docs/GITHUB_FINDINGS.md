# GitHub findings and attribution

The recorded GitHub REST repository search for `q=5CS045` returned **102 results on 4 December 2026**, with `incomplete_results: false`. The saved response is `docs/github-search.json`; it is a search snapshot, not an inventory of every assessment implementation. Repository names and descriptions suggest relevance but do not confirm the official task, assessment year, or compliance with the current brief. The search endpoint is linked for reproducibility; its result count can change. [1]

## Contextual student repositories

The visited [brajdi/5cs045-gamevault repository](https://github.com/brajdi/5cs045-gamevault) describes itself as “Fullstack Development Assessment” and contains PHP files with `ajax`, `templates`, and `vendor` directories. Its registration and sign-in flows use a session-backed arithmetic question and a hidden bot-trap field, both relevant to the supplied rubric. Folio now implements its own expiring, single-use challenge and honeypot; no code from GameVault was copied. It was a relevant contextual match, not a confirmed official solution to this exact task. No licence was identified in the review. Public visibility alone is not a permission to copy. [2]

The visited [NibbsMate/FULLSTACKDEVELOPMENT-5CS045 repository](https://github.com/NibbsMate/FULLSTACKDEVELOPMENT-5CS045) contains weekly workshop material and PHP files. It is useful as evidence of module-related practice, not as proof of the assessment's exact requirements. No student code from this repository was reused in Folio. [3]

Use these links for context and comparison only. The supplied assessment transcript warns against copying code without understanding it. Explain Folio's own request flow, SQL, ownership checks, templates, and validation using [the presentation guide](PRESENTATION_GUIDE.md). Finding a similar repository does not establish authenticity, permission, or a likely grade.

## Third-party components actually included

[Twig](https://github.com/twigphp/twig) is the PHP template engine used by Folio. `composer.lock` records `twig/twig` **v3.31.1** under **BSD-3-Clause**; its bundled licence is `vendor/twig/twig/LICENSE`. The included Symfony deprecation-contracts and polyfill packages are MIT licensed, with their licence files retained in `vendor/symfony/`. These are dependency uses, separate from the contextual student-code search. [4]

[Libre Baskerville](https://github.com/impallari/libre-baskerville) supplies the local display font. The font source used is [google/fonts, ofl/librebaskerville](https://github.com/google/fonts/tree/main/ofl/librebaskerville). The included `public/assets/fonts/OFL.txt` identifies the project authors, the reserved font name, and **SIL Open Font License 1.1**. Keep that notice with the font when distributing the project. [5] [6]

Do not remove third-party notices from the submission ZIP. These component licences do not automatically license unrelated student repositories or establish a licence for the application's original code.

## References

[1]: https://api.github.com/search/repositories?q=5CS045 "GitHub REST repository search for 5CS045"
[2]: https://github.com/brajdi/5cs045-gamevault "brajdi 5cs045-gamevault repository"
[3]: https://github.com/NibbsMate/FULLSTACKDEVELOPMENT-5CS045 "NibbsMate Full Stack Development 5CS045 repository"
[4]: https://github.com/twigphp/twig "Twig template engine repository"
[5]: https://github.com/impallari/libre-baskerville "Libre Baskerville project repository"
[6]: https://github.com/google/fonts/tree/main/ofl/librebaskerville "Google Fonts Libre Baskerville source and licence"
