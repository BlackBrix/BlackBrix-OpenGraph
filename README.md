# BlackBrix OpenGraph

**Open Graph and Twitter/X Card metadata for Joomla 5 and 6.**

BlackBrix OpenGraph is a lightweight **Joomla system plugin** that generates social sharing metadata for Joomla articles and other site pages. It supports Joomla article images, `{modal image="..."}` directives, JCE popup links, HTML images and optional per-article text/image overrides. It has no external API calls, no JavaScript requirement and no additional database tables.

**Version:** 1.0.8 (stable release)  
**Tested with:** Joomla 5.4.10 and Joomla 6.2.x (including 6.2.1)  
**PHP:** 8.2 or newer, with `dom` and `mbstring`  
**License:** GPL-3.0-or-later (see [`LICENSE-GPLv3.txt`](LICENSE-GPLv3.txt))

## Installation

1. Download the **`plg_system_opengraph-1.0.8.zip`** attachment from this repository's **Releases** page. **Do not use GitHub's automatic “Source code (zip)” archive as the Joomla installer.**
2. In Joomla, open **System → Install → Extensions** and upload the installer ZIP.
3. Open **System → Manage → Plugins** (or the corresponding plugin manager), find **System - BlackBrix OpenGraph** and enable it.
4. Open the plugin to configure its options; clear page caches when testing. Disable competing Open Graph generators to avoid duplicate metadata.

Installing the new ZIP over a previous version updates the plugin without resetting its saved configuration. The extension identity remains `system/opengraph`.

## Quick start

No article changes are required. The plugin automatically generates Open Graph metadata and Twitter/X Card tags. To override a specific article's description or sharing image, add these optional directives to the article's **introtext or fulltext**:

```text
{opengraph_text}A short public description for social media.{/opengraph_text}
{opengraph_pic}images/social/my-preview.jpg{/opengraph_pic}
```

- `{opengraph_text}` replaces **both** `og:description` and `twitter:description`; each uses its separately configured character limit.
- `{opengraph_pic}` replaces all automatically selected images and the fallback. The image path is **relative to the Joomla installation URL**, not the article URL. Leading `../` segments may reach a directory outside Joomla **on the same origin**, but may not climb above the domain root. For example, with Joomla at `https://example.org/joomla/`, `../shared/photo.jpg` becomes `https://example.org/shared/photo.jpg`. Do not enter `https://`, a leading `/`, or filesystem paths.
- The directives and their content are removed from normal article output when Joomla calls `onContentPrepare` in a supported context.
- Use only information intended to be **public** in override blocks.

The automatic `{modal image="..."}` detector also recognizes same-origin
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
| **Detect Joomla article images** | Yes | Use `image_intro` first, then `image_fulltext`. |
| **Detect images in article text** | Yes | Master switch for the three text-image detectors below. |
| **Detect `{modal image="..."}` tags** | Yes | Discover image paths in stored `{modal}` directives. |
| **Detect JCE popup image links** | Yes | Discover linked image from an `a.jcepopup` element containing an image. |
| **Detect HTML img elements** | Yes | Discover images in `img src` and supported linked/thumbnail variants. |
| **Open Graph description length** | 200 | Limit for `og:description` (1–2000 UTF-8 characters, **plus** `…` if shortened). |
| **Twitter/X description length** | 200 | Separate limit for `twitter:description` (1–2000, plus ellipsis if shortened). |

See [Configuration reference](docs/CONFIGURATION.md) for a description of **every** backend option, priorities and privacy implications.

## Image selection order

For an accessible published Joomla article:

1. Explicit `{opengraph_pic}` (highest priority, even if all image detectors are disabled).
2. Joomla's configured intro image, then full article image, if enabled.
3. First eligible image in stored article text, considering the corresponding `{modal}`, JCE and HTML detector switches, HTML order and Joomla's intro-display setting.
4. The optional fallback image.

An **empty or invalid** `{opengraph_pic}` intentionally prevents any other image or fallback from being selected. Without an image, the plugin emits a `twitter:card` of `summary` instead of `summary_large_image`.

For home, category, archive and other non-article pages, the plugin uses Joomla's document title/description and the optional fallback image.

## Privacy and access control

The plugin reads saved article text directly for metadata. It checks current user view levels, article/category publication state, parent-category access, publication windows and active language when the language filter is enabled. Social crawlers generally visit as guests; metadata from access-restricted articles is not generated for a guest.

**Important:** Unknown third-party plugin blocks may hide text based on user identity. By default the plugin removes paired foreign `{plugin}...{/plugin}` blocks **with their text** from automatic social descriptions. Only enable the unsafe compatibility option if all enclosed content is public. For a predictable public summary, prefer `{opengraph_text}`.

See [`SECURITY.md`](SECURITY.md) and the configuration reference. The plugin does not inspect remote image contents or guarantee image dimensions, MIME type or social-network cache refresh.

## Verification

- **v1.0.8:** Maintainer-run Joomla 5 and Joomla 6 integration checks passed, including relative same-origin parent-directory picture overrides and the existing automatic `{modal}`, HTML image, and JCE popup detection. No regression was reported.
- **v1.0.7:** Public-page metadata, explicit text/image overrides, description limits, foreign-plugin block filtering and protected article access were checked on Joomla 5 and Joomla 6 with guests and authorized accounts.
- PHP syntax and internal parser/URL, access-query and event-context checks passed. The internal test harness and private test fixtures are maintained separately and are **not included** in the public Git repository or installer ZIP.

These are results from specific tested configurations, not a penetration test or a universal security guarantee.

## Documentation

- [Complete backend settings](docs/CONFIGURATION.md)
- [Using `{opengraph_text}` and `{opengraph_pic}`](docs/ARTICLE_TAGS.md)
- [Publishing updates with GitHub Desktop](docs/GITHUB_DESKTOP_UPDATES.md)
- [Change history](CHANGELOG.md)
- [v1.0.8 release notes](RELEASE_1.0.8.md)
- [v1.0.7 release notes](RELEASE_1.0.7.md)
- [Security notes](SECURITY.md)

## License

Copyright (C) 2026 BlackBrix contributors. BlackBrix OpenGraph is distributed under the **GNU General Public License version 3 or (at your option) any later version** (`GPL-3.0-or-later`). See [`LICENSE-GPLv3.txt`](LICENSE-GPLv3.txt) for the complete GPLv3 license text.

This program is distributed in the hope that it will be useful, but **WITHOUT ANY WARRANTY**, including any implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
