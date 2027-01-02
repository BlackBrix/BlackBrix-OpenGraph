# BlackBrix OpenGraph

## Overview

**Open Graph and Twitter/X Card metadata for Joomla 5 and 6.**

## Features

BlackBrix OpenGraph is a lightweight **Joomla system plugin** that generates social sharing metadata for Joomla articles and other site pages. It supports Joomla article images, `{image-popup}` / `{image-gallery}` tags, legacy `{modal image="..."}` and `{modal gallery="..."}{/modal}` directives, JCE popup links, HTML images and optional per-article text/image overrides. It has no external API calls, no JavaScript requirement and no additional database tables.

**Version:** 1.1.4 (stable)

## Requirements

- Joomla 5.4.x or 6.2.x with PHP 8.4.x or 8.5.x and Joomla's standard PHP requirements, including DOM/libxml, JSON, ctype and mbstring.
- A database supported by the installed Joomla version. The plugin uses Joomla's database driver and existing tables. The integration checks below used MariaDB.
- Public gallery directories readable by PHP, with a matching filesystem and URL layout.
- No third-party extensions or Backward Compatibility 6 plugin required.

**License:** GPL-3.0-or-later (see [`LICENSE`](LICENSE))

## Tested Environments

### Version 1.1.4

Local tests used Joomla 5.4.12 and 6.2.2, PHP 8.5.14 and MariaDB 11.8.9. Backward Compatibility 6 was disabled on Joomla 6. Both sites passed a fresh install and direct updates from 1.1.0 through 1.1.3. We checked image selection and descriptions in the HTML returned by Joomla, including 24 cases per site covering two tag types, two article fields and six separator variants. Another 74 checks per site covered the original failure cases across image sources. We also ran 136 checks per site for attribute spacing, path padding, filenames, source priority and invalid overrides.

### Version 1.1.3

Local integration tests used Joomla 5.4.12 and Joomla 6.2.2 with PHP 8.5.14 and MariaDB 11.8.9. Backward Compatibility 6 was disabled on Joomla 6. Both installations passed a clean install, removal and direct updates from 1.1.0, 1.1.1 and 1.1.2. All 13 settings were preserved.

Each installation passed 49 regression cases, 18 additional image selection checks and 23 checks covering descriptions, metadata and access. The 49 regression cases produced identical HTTP status codes and social metadata on 1.1.2 and 1.1.3. Separate tests verified the fix for nested blocks. PHP 8.4 remains supported and was outside this test run.

### Version 1.1.2

Before the packaging change, the maintainer ran 10 manual checks on each site, including a direct update from 1.1.0 to 1.1.2 and checks of image selection in article metadata. All 20 checks passed.

| Joomla | PHP | Backward Compatibility 6 | Manual checks |
| --- | --- | --- | --- |
| 5.4.12 | 8.4.29 | Not applicable | 10/10 passed |
| 6.2.2 | 8.5.14 | Disabled | 10/10 passed |

The final installer passed local integration tests on Joomla 5.4.12 and 6.2.2 with PHP 8.5.14 and MariaDB 11.8.9. Backward Compatibility 6 was disabled on Joomla 6. Both systems passed a fresh installation and updates from 1.1.0, 1.1.1 and the earlier 1.1.2 test package. The updates preserved plugin settings and removed the old documentation. All 49 regression checks passed on each system after the direct update from 1.1.0.

### Version 1.1.0 development series

The maintainer reported the following results for the alpha releases.

| Joomla | PHP | Backward Compatibility 6 | Test results |
| --- | --- | --- | --- |
| 5.4.x | 8.4.x | Not applicable | 31 applicable alpha1 tests and 10 alpha2 regression tests passed |
| 6.2.x | 8.5.x | **Disabled for all tests** | 33 alpha1 tests and 10 alpha2 regression tests passed |

Other Joomla/PHP combinations have not been independently verified by these test runs. These are functional test results, not security certifications.

## Installation

1. Download the **`plg_system_opengraph-1.1.4.zip`** attachment from this repository's **Releases** page. **Do not use GitHub's automatic “Source code (zip)” archive as the Joomla installer.**
2. In Joomla, open **System → Install → Extensions** and upload the installer ZIP.
3. Open **System → Manage → Plugins** (or the corresponding plugin manager), find **System - BlackBrix OpenGraph** and enable it.
4. Open the plugin to configure its options. Clear page caches when testing. Disable competing Open Graph generators to avoid duplicate metadata.

## Updating

Back up the site first. When upgrading an older package that installed documentation, Joomla removes the previously installed Markdown files and the plugin's `docs/` directory during the update. Move any personal files out of that directory beforehand. The documentation remains available in this repository.

You can update directly from 1.1.0, 1.1.1, 1.1.2 or 1.1.3. Installing the new ZIP over a previous version updates the plugin without resetting its saved configuration. The extension identity remains `system/opengraph`.

## Uninstallation

In **System → Manage → Extensions**, select **System - BlackBrix OpenGraph** and uninstall it. Article text is preserved. Remove any remaining OpenGraph override blocks from articles to prevent them appearing as plain text.

## Usage

No article changes are required. The plugin automatically generates Open Graph metadata and Twitter/X Card tags. To override a specific article's description or sharing image, add these optional directives to the article's **introtext or fulltext**:

```text
{opengraph_text}A short public description for social media.{/opengraph_text}
{opengraph_pic}images/social/my-preview.jpg{/opengraph_pic}
```

- `{opengraph_text}` replaces **both** `og:description` and `twitter:description`; each uses its separately configured character limit.
- `{opengraph_pic}` replaces all automatically selected images and the fallback. The image path is **relative to the Joomla installation URL**, not the article URL. Leading `../` segments may reach a directory outside Joomla **on the same origin**, but may not climb above the domain root. For example, with Joomla at `https://example.org/joomla/`, `../shared/photo.jpg` becomes `https://example.org/shared/photo.jpg`. Do not enter `https://`, a leading `/`, or filesystem paths.
- The directives and their content are removed from normal article output when Joomla calls `onContentPrepare` in a supported context.
- Use only information intended to be **public** in override blocks.

The existing automatic `{modal image="..."}` detector also recognizes same-origin
parent-directory paths, for example
`{modal image="../shared/photo.jpg" group="gallery"}{/modal}`. This behavior
already existed before 1.0.8; the 1.0.8 change extends **explicit picture
overrides** to accept the same path style. The higher-priority Joomla intro/full
image settings still apply. Relative paths on a test subdomain resolve on that
subdomain, not the main website's domain.

See [Article overrides and examples](docs/ARTICLE_TAGS.md) for details and common mistakes.

## Configuration at a glance

| Backend option | Default | What it controls |
| --- | --- | --- |
| **Fallback image** | Empty | Joomla-root-relative image used if no article image is selected; when empty, missing images are omitted. |
| **Facebook Page ID** | Empty | Optional numeric ID for `fb:pages`; leave blank to omit it. |
| **Canonical site origin (optional)** | Empty | Trusted origin such as `https://example.org`, **without a directory path**. Affects local generated URLs. |
| **Keep text inside foreign plugin blocks (unsafe)** | **No** | Default removes both third-party paired tags and enclosed text from automatic descriptions. Yes restores older behavior and can disclose hidden text. |
| **Detect Joomla article images** | Yes | In full article view, prefer `image_fulltext`, falling back to `image_intro` when absent; matching alt text is used. |
| **Detect images in article text** | Yes | Master switch for all five text-image detectors below. |
| **Detect `{image-popup}` tags** | Yes | Use the original image from `image`, never a thumbnail; optional `alt` is used as image alt text. |
| **Detect `{image-gallery}` tags** | Yes | Inspect the local directory and choose the first eligible original in natural filename order; random modes do not change the result. |
| **Detect legacy {modal} images and galleries** | Yes | Read `image` or select the first eligible original in a paired `gallery` tag. |
| **Detect JCE popup image links** | Yes | Discover linked image from an `a.jcepopup` element containing an image. |
| **Detect HTML img elements** | Yes | Use `img src` or the surrounding link to a supported image. |
| **Open Graph description length** | 200 | Limit for `og:description` (1–2000 UTF-8 characters, **plus** `…` if shortened). |
| **Twitter/X description length** | 200 | Separate limit for `twitter:description` (1–2000, plus ellipsis if shortened). |

See [Configuration reference](docs/CONFIGURATION.md) for a description of **every** backend option, priorities and privacy implications.

## Image selection order

For an accessible published Joomla article:

1. Explicit `{opengraph_pic}` (highest priority, even if all image detectors are disabled).
2. Joomla's configured full article image (`image_fulltext`), then its intro image (`image_intro`) if no full image is set, when enabled.
3. First eligible image in stored article text, considering `{image-popup}`, `{image-gallery}`, `{modal}`, JCE and HTML detector switches, HTML order and Joomla's intro-display setting.
4. The optional fallback image.

An **empty or invalid** `{opengraph_pic}` intentionally prevents any other image or fallback from being selected. Without an image, the plugin emits a `twitter:card` of `summary` instead of `summary_large_image`.

For home, category, archive and other non-article pages, the plugin uses Joomla's document title/description and the optional fallback image.

## Legacy modal galleries

```text
{modal gallery="images/photos/event" thumbnail-width="160"}{/modal}
```

Since 1.1.1, the **modal** switch covers both legacy single images and paired galleries. A gallery needs no group. OpenGraph uses the same natural ordering and local file checks as for `{image-gallery}`. The two switches are independent. If the directory yields no usable image, the search continues. See [article examples](docs/ARTICLE_TAGS.md).

## Image-Popup and gallery tags (introduced in 1.1.0)

Both tag types are read from the **saved article text**, before the Image-Popup plugin renders thumbnails. OpenGraph therefore uses the original image path. Examples:

```text
{image-popup width="160" image="images/photos/Portrait ü.jpg" alt="A public image" group="Events"}
{image-gallery path="images/photos/event" group="Events" output="random_all"}
```

All supported image shortcodes accept ordinary and non-breaking spaces after the tag name, between attributes and around the equals sign. This includes U+00A0, `&nbsp;`, `&#160;`, `&#xA0;` and narrow non-breaking spaces (U+202F). The plugin removes tag syntax from social descriptions.

OpenGraph trims surrounding whitespace from image paths, including Joomla article fields, fallback images and `{opengraph_pic}` overrides. Spaces inside filenames remain distinct. A regular space becomes `%20` and U+00A0 becomes `%C2%A0`. Existing percent escapes are preserved.

For JCE links and HTML images, OpenGraph tolerates non-breaking spaces separating attributes on the copy used for metadata. Use ordinary spaces in HTML markup for browser compatibility. The plugin does not rewrite saved articles or repair the visible HTML.

The `image-popup` `image` parameter accepts Joomla-root-relative paths, including permitted leading `../` for a public directory at the same website origin. It accepts both quote styles, arbitrary attribute order, UTF-8 filenames and HTML entities. The optional `alt` attribute supplies `og:image:alt`; `caption`, `width`, `group` and `lazy` do not override the description or influence OpenGraph image selection. For a strict new tag, unexpected/duplicate parameters are ignored as a candidate.

The `image-gallery` tag requires `path` and `group`. The plugin independently scans the local directory, sorts names naturally (`photo2.jpg` before `photo10.jpg`), validates the eligible original files and selects the first valid image. `all`, `random` and `random_all` select the **same** OpenGraph image. It never uses `_resized`, traverses subfolders, generates thumbnails or calls Image-Popup. Gallery detection expects the physical directory tree to match the public Joomla URL layout; it requires read access to that directory, without dependence on Image-Popup being installed. Only JPEG, PNG, GIF and WebP files are eligible in a gallery. The plugin does not fetch files via HTTP.

Old `{modal}` and JCE popup detection remains enabled for a gradual migration. In mixed article content, the first eligible source in the preferred article text takes priority, regardless of shortcode format.

## Build from Source

Run `python3 build.py` from the repository root with Python 3.9 or later. See [BUILD.md](BUILD.md) for Windows and Linux.

## Security

The plugin reads saved article text directly for metadata. It checks current user view levels, article/category publication state, parent-category access, publication windows and active language when the language filter is enabled. Social crawlers generally visit as guests; metadata from access-restricted articles is not generated for a guest.

**Important:** Unknown third-party plugin blocks may hide text based on user identity. By default the plugin removes paired foreign `{plugin}...{/plugin}` blocks **with their text** from automatic social descriptions. This includes nested pairs that use the same name. Only enable the unsafe compatibility option if all enclosed content is public. For a predictable public summary, prefer `{opengraph_text}`.

See [`SECURITY.md`](SECURITY.md) and the configuration reference. The plugin does not inspect remote image contents or guarantee social-network cache refresh. New gallery detection checks local candidate file types, sizes and dimensions, but does not guarantee their HTTP availability or social-network suitability.

## Verification

Run the [standalone image tag tests](tests/image-tags.php) with `php tests/image-tags.php` from the repository root.

- **v1.1.0 (stable):** Released from the alpha2 functional code without changing runtime behavior. The maintainer reported 10/10 alpha2 regression tests passed on each of Joomla 5.4.x / PHP 8.4.x and Joomla 6.2.x / PHP 8.5.x. **All Joomla 6 tests had Backward Compatibility 6 disabled.** Installer/build and PHP syntax checks were repeated for the stable package.
- **v1.1.0-alpha1:** The maintainer reported 31/31 applicable checks on Joomla 5.4.x / PHP 8.4.x and 33/33 on Joomla 6.2.x / PHP 8.5.x (Backward Compatibility 6 disabled); the article-image priority was subsequently corrected in alpha2.
- **v1.0.8:** Maintainer-run Joomla 5 and Joomla 6 integration checks passed, including relative same-origin parent-directory picture overrides and the existing automatic `{modal}`, HTML image, and JCE popup detection. No regression was reported.
- **v1.0.7:** Public-page metadata, explicit text/image overrides, description limits, foreign-plugin block filtering and protected article access were checked on Joomla 5 and Joomla 6 with guests and authorized accounts.
- PHP syntax and internal parser/URL, access-query and event-context checks passed. The internal test harness and private test fixtures are maintained separately and are **not included** in the public Git repository or installer ZIP.

These are results from specific tested configurations, not a penetration test or a universal security guarantee.

## Support

Use the repository issue tracker for reproducible problems with anonymised examples. Report vulnerabilities privately as described in [SECURITY.md](SECURITY.md).

## Documentation

- [Complete backend settings](docs/CONFIGURATION.md)
- [Using `{opengraph_text}` and `{opengraph_pic}`](docs/ARTICLE_TAGS.md)
- [Change history](CHANGELOG.md)
- [v1.1.4 release notes](docs/releases/RELEASE_1.1.4.md)
- [v1.1.3 release notes](docs/releases/RELEASE_1.1.3.md)
- [v1.1.2 release notes](docs/releases/RELEASE_1.1.2.md)
- [v1.1.1 release notes](docs/releases/RELEASE_1.1.1.md)
- [v1.1.0 release notes](docs/releases/RELEASE_1.1.0.md)
- [v1.1.0-alpha2 release notes](docs/releases/RELEASE_1.1.0-alpha2.md)
- [v1.1.0-alpha1 release notes](docs/releases/RELEASE_1.1.0-alpha1.md)
- [v1.0.8 release notes](docs/releases/RELEASE_1.0.8.md)
- [v1.0.7 release notes](docs/releases/RELEASE_1.0.7.md)
- [Security notes](SECURITY.md)
- [Build from source](BUILD.md)
- [Disclaimer](DISCLAIMER.md)

## License

Copyright (C) 2026–2027 BlackBrix contributors. BlackBrix OpenGraph is distributed under the **GNU General Public License version 3 or (at your option) any later version** (`GPL-3.0-or-later`). See [`LICENSE`](LICENSE) for the complete GPLv3 license text.

This program is distributed in the hope that it will be useful, but **WITHOUT ANY WARRANTY**, including any implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.

## Disclaimer
This software is provided **"AS IS"**, without warranty of any kind.
Use at your own risk. This software is not intended for use in mission-critical, business-critical, or safety-critical environments.
Always test the software in a suitable test environment and create adequate backups before installing or updating it on a production system.
For further details, please refer to [DISCLAIMER.md](DISCLAIMER.md) and [LICENSE](LICENSE).
