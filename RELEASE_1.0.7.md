# BlackBrix OpenGraph 1.0.7

**First public release** — Joomla 5 / Joomla 6 system plugin for Open Graph and Twitter/X Card metadata.

## Highlights

- Automatically generates `og:title`, `og:description`, `og:image`, `og:url`, Twitter/X Card fields and article metadata from accessible Joomla content.
- Detects Joomla intro/full images, `{modal image="..."}` markup, JCE popup links and HTML images, with independently configurable detection switches.
- Supports optional per-article overrides:

  ```text
  {opengraph_text}A short public description for social media.{/opengraph_text}
  {opengraph_pic}images/social/preview.jpg{/opengraph_pic}
  ```

- Separate Open Graph and Twitter/X description limits, optional Facebook Page ID, optional fallback image and optional canonical site origin.
- Security-focused handling of access-restricted content and unknown third-party plugin blocks.
- English and German administration translations.

## Important behavior in 1.0.7

**Default-safe third-party shortcode handling:** Automatically generated descriptions now remove unknown paired `{plugin}...{/plugin}` blocks **including the enclosed text**. A backend compatibility option can restore the old behavior, but it is **unsafe** if content plugins hide members-only text. For articles containing restricted blocks, use an explicit public `{opengraph_text}`.

**Picture overrides:** `{opengraph_pic}` accepts a Joomla-installation-relative image path, e.g. `images/social/preview.jpg`. A present but invalid/empty picture override intentionally suppresses all image metadata rather than silently selecting another image.

## Compatibility and tests

- **Tested:** Joomla 5.4.10 and Joomla 6.2.x (including 6.2.1), PHP 8.4 / 8.5 environment.
- **Minimum PHP:** 8.2 with `dom` and `mbstring`.
- **Integration:** 24 public metadata URLs; four article-override cases; shorter/longer description limits; foreign-shortcode filtering; two protected article pages viewed as guests and authorized users.
- **Local:** PHP syntax and 38 parser/URL assertions, SQL access-query checks and 15 event-context transformations.

## Installation

**Download the attached file `plg_system_opengraph-1.0.7.zip` and install it with Joomla's extension installer.** This is the installable plugin ZIP. GitHub's automatically generated **Source code (zip)** is for developers and is not the supported installer download.

After installation, enable **System - BlackBrix OpenGraph** in Joomla's plugin manager. Existing plugin configurations are preserved when updating.

## Documentation

The repository includes `README.md`, `docs/CONFIGURATION.md` (all plugin options), `docs/ARTICLE_TAGS.md` (override examples), `SECURITY.md` and `CHANGELOG.md`.

This is a historical release note. The current source tree is licensed under GPL-3.0-or-later; see [`LICENSE-GPLv3.txt`](LICENSE-GPLv3.txt). License notices in already-published release assets are unchanged.
