# BlackBrix OpenGraph 1.1.0-alpha2 — Pre-release

**Status:** Testing pre-release; not a stable version. **License:** GPL-3.0-or-later.

## Fixed: Joomla article image selection

On an individual full article page (`com_content`, `view=article`), the configured **Full Article Image** (`image_fulltext`) now has precedence over the **Intro Image** (`image_intro`). If no full article image is configured, OpenGraph uses the intro image as before. The matching `image_fulltext_alt` or `image_intro_alt` field supplies the alternative text. This matches the normal Joomla full-article view, which typically displays the complete article image instead of its blog/list introduction image.

The image source priority is:

1. Explicit `{opengraph_pic}` override.
2. Full Article Image, falling back to Intro Image.
3. First suitable image found in the article text (existing introtext/fulltext policy, including `{image-popup}`, `{image-gallery}`, legacy `{modal}`, JCE and HTML images).
4. Fallback image.

## Unchanged

- All new individual Image-Popup and deterministic image-gallery detection introduced in alpha1.
- Existing `{modal}`/JCE/HTML detection and all backend switches, defaults and descriptions.
- Joomla article-text image priority including the `show_intro` behavior.
- Joomla extension identity, configuration keys, update path and licensing.

## Tested environments

The preceding **1.1.0-alpha1** passed **31 applicable checks** on Joomla 5.4.x with PHP 8.4.x and **33 checks** on Joomla 6.2.x with PHP 8.5.x. **All Joomla 6 tests used Backward Compatibility 6 disabled.** This does not constitute a Joomla runtime test of the changed alpha2 code; recheck the full-article image override before publishing a stable release.

## Installation and verification

Install `plg_system_opengraph-1.1.0-alpha2.zip` using Joomla's normal Extensions installer. Confirm existing plugin settings remain unchanged. On a public article with both configured images, check `og:image` and `twitter:image` point at the **full article** image, and `og:image:alt` / `twitter:image:alt` reflect the full-image alt text. Then remove only the full-image setting to confirm fallback to the intro image. Recheck a text-only article to confirm the previous introtext/fulltext priority, and an article with an explicit `{opengraph_pic}` override.

## Packaging

Use the official installer ZIP, not GitHub's automatically generated source archive. The GitHub source provides `build.py`, licensing and documentation. No private test material belongs in the public source repository or the Joomla installer.
