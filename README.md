# Feed2JS — maintained fork

> **This is an actively maintained fork of [Alan Levine's Feed2JS](https://github.com/cogdog/feed2js)**
> (cogdogblog.com), the copy/paste RSS-to-JavaScript widget from 2004. The original
> repository was archived in December 2026 and declared "dead"; this fork keeps the
> classic URL API alive on modern PHP, keeps the GPL license, and gives credit where
> credit is due. If you are the original author and would like this fork taken down,
> redirected, or handed off — open an issue and it will be handled respectfully.

Embed any RSS/Atom feed into any web page with one script tag:

```html
<script src="https://your-server.example/feed2js.php?src=https://example.com/feed.xml&chan=y&desc=1"></script>
```

No database, no build step — drop the files on any PHP web host.

## Requirements

PHP **8.4+** with `simplexml` and `dom` (and `curl` if you like it faster).
Modern PHP throughout — enums, readonly classes, match expressions. Verified
on PHP 8.4 and 8.5 in CI.

## What this fork changes

Everything upstream does — same `feed2js.php?src=...` query API, same `document.write`
output, same `rss-box` / `rss-item` CSS hooks — plus:

| Area | Before | Now |
| --- | --- | --- |
| PHP | "will not run under PHP 8" | 8.4+ — enums, readonly classes, match, property guards |
| Malformed feeds | fatal `FeedException` after the rss-php swap | graceful JS error message |
| HTML pages as feed URL | uncaught parse error | graceful JS error message |
| Feed URLs with query strings | query string silently stripped | preserved |
| `https://` feed URLs | rejected (only `http://` accepted) | accepted |
| `html=p` mode | newline→`<br />` feature dead since ~2009 (whitespace collapsed first) | actually works |
| Feed content containing `</script>` | could break out of the host page's script block | neutralized to `<\/script` |
| Item/channel links with `javascript:` or `data:` schemes | emitted as clickable hrefs (click-based XSS) | scheme allowlist (http/https/mailto/ftp/urn) |
| XXE / entity-expansion feeds | depended on libxml defaults | external entities never fetched; expansion bombs rejected gracefully |
| `css=` / `targ=` params | interpolated raw into output | sanitized to `[A-Za-z0-9_-]` |
| `src[]=...` array query params | crashed on PHP 8 | ignored as non-scalar |
| `HTTP://` (uppercase scheme) feed URLs | rejected | accepted (schemes are case-insensitive) |
| Dublin Core (`dc:creator`, `dc:date`) | key layout changed with rss-php swap; author/date silently missing on many feeds | both Magpie-style and rss-php-style keys handled |
| Feeds with exactly one item | item treated as a field list, rendered garbage | normalized to a list |
| Guid-only items (no link) | PHP 8 array-to-string error | guid used as the link |
| `error_reporting(0)` | all errors hidden | errors go to the server log, never into the JS |
| Tool pages (`build.php`, `preview.php`, `style.php`, `style_preview.php`) | reflected XSS in every form echo; `style_preview.php` could `include` an attacker-named file | all output escaped; CSS flavors restricted to a fixed whitelist; CSS edit box can no longer `</style>`-break out; pages run warning-free on PHP 8 |
| `footer` / `nosource.php` | reflected XSS via `$_SERVER['PHP_SELF']`; hardcoded `http://` | escaped; scheme-aware URLs |
| Tests | none | PHPUnit (59 tests) + a 65-scenario Gherkin/Behat suite of unhappy paths (broken feeds, XSS, XXE, floods, tool pages), incl. live `php -S` end-to-end |
| Packaging | hand-copied files | composer metadata + CI + `LICENSE` file (GPL-2+, as always) |

Also trims repo cruft (an ancient `.svn` directory, duplicated bootstrap assets left
as-is on purpose — they only back the tool pages, which are kept and now hardened).

## URL parameters

| Param | Values | Meaning |
| --- | --- | --- |
| `src` | feed URL | **required** RSS/Atom feed (http/https) |
| `chan` | `n` `y` `title` `titlelinkno` `linkno` | show channel/feed header (default `n`) |
| `num` | `0`–`n` | max items (`0` = all) |
| `desc` | `0` `1` `n>1` `-1` | no description / full / truncate to n chars / items without titles |
| `au` | present = yes | show item author (dc:creator / Atom author) |
| `date` | present = yes | show item date |
| `tz` | `feed`, `-10`, `2.5` | print feed's date string, or convert with UTC offset in hours |
| `targ` | `n` `y` `popup` *framename* | link targets: self / `_blank` / `popupfeed()` / named frame |
| `html` | `n` `a` `p` | strip HTML / allow HTML / convert newlines to `<br />` |
| `css` | name | adds `-name` to the `rss-box` CSS class |
| `pc` | `y` | add Play links for podcast enclosures |

## Installation

Copy the files to any PHP host (classic mode), or:

```bash
composer require dzimet/feed2js
```

Then point users at `feed2js.php?src=...`. Make `cache/` writable; cache lifetime,
date format, timezone and optional domain restriction live in `feed2js.config.php`.

## Development

```bash
composer install
composer test         # PHPUnit: unit + live php -S integration (strict: notices/deprecations fail)
composer test:gherkin # Behat: Gherkin suite of unhappy paths (broken feeds, XSS, XXE, floods)
composer test:all     # both
```

Layout: `feed2js.php` (front controller), `src/` (`Options` — the validated query
API, `Renderer` — the JS generation), `Feed.inc.php` (vendored rss-php fork, BSD).

## History & license

Feed2JS was created by **Alan Levine** in 2004 and lived at feed2js.org through the
blog-decade. It stays licensed **GPL-2.0-or-later**, copyright Alan Levine
2004–2013 (see [LICENSE](LICENSE)); this fork's modifications carry the same license.
The feed parser is a modified [rss-php](https://github.com/dg/rss-php) (BSD, David
Grudl), swapped in for Magpie before the original's archival.
