# BlackBrix OpenGraph 1.0.8

**Stable release.** Verified by the maintainer on Joomla 5 and Joomla 6. No regressions were reported.

## Change

The optional `{opengraph_pic}` directive now supports same-origin image files in directories **above the Joomla installation URL path**, using leading `../` segments.

For Joomla installed at `https://example.org/joomla/`:

```text
{opengraph_pic}../shared/images/poster.jpg{/opengraph_pic}
```

This produces `https://example.org/shared/images/poster.jpg` for `og:image`, `og:image:secure_url`, and `twitter:image` when the site uses HTTPS.

This works without any physical filesystem lookup: the result is a URL under the configured website origin. Images must be publicly reachable by social-network crawlers.

### Existing automatic `{modal}` image support

Automatic `{modal}` detection already supports leading relative parent-directory
paths if the corresponding backend switches are enabled. For example:

```text
{modal image="../shared/photos/gallery-image.jpg" group="gallery"}{/modal}
```

With Joomla installed at `https://example.org/cms/`, the selected image URL is
`https://example.org/shared/photos/gallery-image.jpg`. This automatic image
detector is **unchanged** from 1.0.7. Joomla configured article images still
take priority over automatically detected article-text images.

### Existing HTML image and JCE popup detection

The normal `<img src="../shared/picture.jpg">` detector also recognizes
parent-directory image paths. JCE popups such as
`<a class="jcepopup" href="../shared/full.jpg"><img src="images/thumbnail.jpg"></a>`
use the linked full-size image if JCE detection is enabled. These behaviors are
**unchanged** from 1.0.7. The local regression suite now checks them explicitly.

### Safety rules

- Only leading literal `../` segments are allowed; they cannot traverse above the domain root.
- External or protocol-relative URLs, leading `/`, encoded traversal, internal `..` and non-image extensions remain rejected.
- An invalid explicit `{opengraph_pic}` still suppresses automatic image selection and the fallback image, as in 1.0.7.

## Licensing

- Updated the source and Joomla installer to **GPL-3.0-or-later**, with the complete GPLv3 text in `LICENSE-GPLv3.txt`.
- Updated the SPDX license identifiers, the Joomla extension manifest, and English documentation.
- The license update does **not** change the runtime functionality of the plugin.

## Compatibility and verification

- Joomla system plugin for Joomla 5 and 6; requires PHP 8.2 or newer with `dom` and `mbstring`.
- Updating from 1.0.7 retains saved plugin settings; no configuration migrations or database changes.
- Maintainer-run Joomla 5/6 tests of the new relative path override and existing image detectors passed without reported errors.
- PHP syntax and internal parser/URL, SQL-guard and event-context checks passed. Developer test scripts are maintained separately and are not included in the public source package.
- Tests cover the assessed configurations only and do not constitute a security certification.

## Installation

Download the attached **`plg_system_opengraph-1.0.8.zip`** installer (not GitHub's automatic Source code ZIP). Install it via Joomla **System → Install → Extensions**. The update preserves existing plugin configuration.

## Documentation

Read `README.md`, `docs/CONFIGURATION.md`, `docs/ARTICLE_TAGS.md`, `SECURITY.md` and `CHANGELOG.md` in the repository.

**License:** GPL-3.0-or-later (see [`LICENSE-GPLv3.txt`](LICENSE-GPLv3.txt)).
