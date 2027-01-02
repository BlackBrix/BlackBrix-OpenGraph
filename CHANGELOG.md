# Changelog — BlackBrix OpenGraph

All notable changes are documented here. Version numbers follow the `MAJOR.MINOR.PATCH` convention. The source repository starts with the first public release **1.0.7**; earlier versions were tested during development.

## [1.1.4] — 2027-01-02

### Fixed

- Detect `{image-popup}` and `{image-gallery}` when an editor inserts a non-breaking space after the tag name or between attributes. Handle literal U+00A0 and named, decimal and hexadecimal HTML references.
- Strip shortcode syntax with these separators from Open Graph and Twitter/X descriptions. Apply the existing content filter to paired tags with the same separators.
- Accept the same separators around attributes in legacy modal image and gallery tags, JCE links and HTML image tags.
- Trim padding from Joomla article images, gallery paths, image links, explicit picture overrides and fallback images. Keep internal spaces and existing URL escapes intact.

### Changed

- Move Joomla files to `plugin/` and release notes to `docs/releases/`. Keep the installer layout unchanged and update the builder and documentation links.

### Added

- Include standalone image tag regression tests in `tests/`.

## [1.1.3] — 2026-12-26

### Fixed

- Include the version date in Joomla's extension manager and validate it when building the installer.
- Pass only configuration to the Joomla plugin constructor. Inject the database through the service provider and use `createQuery()`.
- Format the UTC publication cutoff with the database driver’s date format. This avoids indirect calls to deprecated Joomla factories.
- Skip files too short to contain the image dimensions before calling `getimagesize()`.

### Security

- Keep the entire outer block out of automatic descriptions when a paired shortcode contains another pair with the same name. The existing opt-in setting for retaining block text is unchanged.

## [1.1.2] — 2026-12-22

### Changed

- Remove site-specific image extraction from query parameters. For ordinary HTML images, prefer a supported image link and otherwise use the stored `src` URL. Preserve JCE detection, gallery exclusions and source priorities.
- Update the German and English help text and correct the README configuration table.
- Keep Markdown files and the `docs/` directory in the source repository. The Joomla installer includes only the manifest, plugin code, language files and `LICENSE`.

## [1.1.1] — 2026-12-22

### Fixed

- Recognise paired legacy `{modal gallery="..."}{/modal}` tags in the article text. Reuse the read-only local gallery scanner and the existing modal switch. Keep source order, image priorities and fallback behaviour.
- Match the legacy Fancybox thumbnail endpoint without embedding an installation-specific parent directory.

### Changed

- Clarify the existing modal setting in German and English. Document gallery migration, requirements and update behaviour.

## [1.1.0] — 2026-12-12 — Stable release

### Added

- Stable support for `{image-popup}` original images and optional `alt`, and for `{image-gallery}` with deterministic natural-order selection of the first valid original image. The gallery choice is independent of `all`, `random` and `random_all` and requires no Image-Popup runtime integration.
- Two separately configurable article-text image detectors with German and English inline help; all previous `{modal}`, JCE and HTML image detection remains supported.

### Changed

- On full article pages, prefer Joomla's `image_fulltext` (and matching alt text), falling back to `image_intro`, without changing the existing introtext/fulltext image selection policy.
- Promote the tested alpha2 implementation without runtime logic changes; retain the `system/opengraph` extension identity and configuration keys for normal Joomla upgrades.
- Align current release documentation, manifest, language-file headers, reproducible installer builder, and English release notes with version 1.1.0; preserve historical changelog entries and release documents.

### Verification

- Maintainer testing: 31 applicable alpha1 checks plus 10 alpha2 regression checks on Joomla 5.4.x / PHP 8.4.x; 33 alpha1 checks plus 10 alpha2 regression checks on Joomla 6.2.x / PHP 8.5.x. **All Joomla 6 tests were carried out with Backward Compatibility 6 disabled.**
- Stable-package PHP syntax, manifest, installer file inventory, reproducible build and sensitive-data scans verified separately. No fresh Joomla runtime test of the final version-only package is claimed.

## [1.1.0-alpha2] — 2026-12-12 — Pre-release

### Fixed

- Prefer Joomla's `image_fulltext` (Full Article Image) over `image_intro` (Intro Image) when generating metadata for the full article view. Use the intro image only if no full image is configured.
- Read the matching `image_fulltext_alt` or `image_intro_alt` field for the selected image rather than mixing an image with the other field's alternate text.
- Keep explicit `{opengraph_pic}` and Joomla article images ahead of text-image candidates; preserve the existing introtext/fulltext selection order for the latter.

### Verification

- The preceding v1.1.0-alpha1 passed 31 applicable live test items on Joomla 5.4.x / PHP 8.4.x and 33 on Joomla 6.2.x / PHP 8.5.x. Backward Compatibility 6 was disabled for all Joomla 6 tests. The article-image preference correction requires new regression tests in v1.1.0-alpha2 before any stable release.

## [1.1.0-alpha1] — 2026-12-11 — Pre-release

### Added

- Recognize original image paths and optional `alt` from `{image-popup}` directives, independent of thumbnails or Image-Popup runtime.
- Recognize `{image-gallery}` and select the first suitable original image by natural filename ordering, regardless of `all`, `random` or `random_all` mode.
- Independent Yes/No backend switches with German and English help texts for both new detectors (default Yes; controlled by the article-text image master switch).
- Reproducible stdlib-only `build.py`, `BUILD.md`, and the project-standard `DISCLAIMER.md`.

### Changed

- Preserve all legacy `{modal}`, JCE and HTML img detection, the existing explicit overrides, and established image priorities.
- Remove a stale reference to a non-distributed GitHub Desktop update guide.
- Standardize the GPLv3 license file as `LICENSE`, included in the repository and Joomla installer.
- Include English guides, security notes and disclaimer in the installer for consistency.

### Security

- Ignore new directives embedded in HTML attributes, comments and non-rendered/code containers.
- Limit local gallery scans to non-hidden, non-symlink public-path directories, without recursive scanning, and check original image file type, size and dimensions.
- Reject unsafe relative paths, traversal above website root, forbidden cache directories and malformed/duplicate shortcode parameters.

### Verification

- PHP 8.4 syntax, standalone parser/gallery checks and reproducible-build validation; Joomla 5.4/6.2 and PHP 8.5 integration tests pending. This is not a stable release.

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
