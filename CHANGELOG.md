# Changelog — BlackBrix OpenGraph

All notable changes are documented here. Version numbers follow the `MAJOR.MINOR.PATCH` convention. The source repository starts with the first public release **1.0.7**; earlier versions were tested during development.

## [1.0.8] — 2026-12-01 — Stable release

### Changed

- Allow a `{opengraph_pic}` image path to begin with one or more literal `../` segments when it remains within the same website origin's URL root (for example, `../shared/images/photo.jpg` with Joomla installed at `/cms/`).
- Retain the strict rejection of external URLs, absolute paths, encoded dot segments, intermediate traversal, and attempts to go beyond the domain URL root.
- Expanded internal regression tests for parent-directory images, nested Joomla roots, rejected traversal, and existing automatic `{modal image="../..." group="..."}{/modal}`, HTML `<img src="../...">`, and JCE popup `<a href="../...">` detection. Update the English article-tag and security documentation.
- No changes to the Joomla plugin identity, configuration schema, general image detection or content rendering.
- Updated project licensing metadata and bundled license text to **GPL-3.0-or-later** (`LICENSE-GPLv3.txt`). Updated README, release notes, manifest and PHP license notices; no licensing-related runtime changes.

### Verification

- PHP syntax, local parser/URL/SQL/event checks, and maintainer-run Joomla 5/6 integration tests passed. No regression was reported. Internal test scripts are maintained separately and are not part of the public distribution.

## [1.0.7] — 2026-11-28 — First public release

### Security and correctness

- Enforced article and category access levels, category ancestor status/access, publication windows and active language checks before selecting article metadata.
- By default, removed unknown paired third-party plugin blocks **with their content** from automatic descriptions to avoid unintentional disclosure. Added an explicitly unsafe compatibility switch for sites that require legacy behavior.
- Made the `{opengraph_text}` / `{opengraph_pic}` parser resistant to malformed or mismatched pairs and ignored tags inside HTML comments.
- Excluded HTML comments, script/style/template content and metadata-only override blocks from automatic article-text image scanning.
- Enforced Joomla-installation-relative image paths for `{opengraph_pic}`; rejected external, scheme-based, traversal and otherwise malformed override image URLs.
- Added optional canonical site origin to control the origin of local generated URLs and reduce reflection of untrusted hostnames.
- Expanded frontend directive cleanup to supported article module event contexts and nested empty wrappers.

### Documentation and packaging

- Bundled the project license text in the source and Joomla installer packages (subsequently updated to GPL-3.0-or-later in v1.0.8).
- Documented every backend option, both article overrides, image priorities and privacy-related limitations in English.
- Added separate GitHub Desktop first-release instructions, security notes and release notes.

### Verification

- PHP syntax and local parser/URL/SQL/event tests passed.
- The 24-URL Joomla 5/6 regression test passed; expected metadata changes were confirmed.
- Protected article page checks as guests and authorized users passed on Joomla 5.4.10 and Joomla 6.2.x.

## [1.0.6] — Development version

- Added `{opengraph_text}` and `{opengraph_pic}` article overrides, frontend display stripping, and Joomla shortcode filtering.
- Adjusted German/English language strings, including quote rendering.

## [1.0.5] — Development version

- Added optional Facebook Page ID, configurable fallback image (empty by default), localized fields and Yes/No switches.

## [1.0.4] — Development version

- Added independent article/HTML image detection options and Open Graph/Twitter description length limits.
