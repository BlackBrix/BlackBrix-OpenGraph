# BlackBrix OpenGraph 1.1.0 — Stable Release

**Version:** 1.1.0  
**Status:** Stable release  
**License:** GPL-3.0-or-later  
**Joomla extension:** `system/opengraph`

## Highlights

- Read `{image-popup image="..." ...}` directly from saved article content and use its **original** image, not a generated thumbnail. Use the optional `alt` parameter for `og:image:alt` and `twitter:image:alt`.
- Read `{image-gallery path="..." group="..." ...}` by scanning the specified accessible local public directory and choosing the first suitable original image in **natural filename order**. This stays the same for `all`, `random` and `random_all`.
- Handle supported relative paths in and above the Joomla installation directory (up to the same domain's URL root), UTF-8 filenames, HTML entities, different quoting and attribute order.
- Keep all legacy `{modal}`, JCE popup and HTML image detection so article content can be migrated gradually.
- Use the **Full Article Image** (`image_fulltext`) before the **Intro Image** (`image_intro`) on full article pages, including the correct matching alternative text. Preserve the previously defined introtext/fulltext order for images found inside article text.
- Preserve `{opengraph_pic}` as the highest-priority explicit image source, followed by Joomla article images, the first suitable text-image source and the configured fallback image.
- Provide two independent backend detection switches with English/German inline help. No dependency on an enabled BlackBrix Image-Popup plugin, no new database tables and no thumbnail generation.

## Tested environments

The maintainer completed the following Joomla integration tests before this stable release:

| Joomla | PHP | Backward Compatibility 6 | Passed checks |
| --- | --- | --- | --- |
| 5.4.x | 8.4.x | Not applicable | 31 applicable checks on alpha1, 10 regression checks on alpha2 |
| 6.2.x | 8.5.x | **Disabled for all tests** | 33 checks on alpha1, 10 regression checks on alpha2 |

The stable release uses the tested alpha2 **functional code unchanged**. Local stable-package syntax, manifest, build reproducibility and package-content checks are separate from Joomla runtime integration testing. Other Joomla/PHP combinations were not exercised in these reports.

## Installation and update

Download **`plg_system_opengraph-1.1.0.zip`** from the GitHub release assets, not GitHub's automatically generated source archive. Install via Joomla **System → Install → Extensions**. The manifest uses `method="upgrade"`; existing extension identity and saved settings are retained on a normal update from version 1.0.8 or the 1.1.0 alpha builds.

Clear Joomla caches after updating and verify `og:image`, `og:image:alt`, `og:description`, `twitter:image` and `twitter:image:alt` in the HTML source of a published article. Check the image URL from an article with both native Joomla images configured, and one with an Image-Popup or gallery directive. Disable competing Open Graph generators.

## Security and limitations

The new image/gallery detectors ignore unsupported or malformed directives and unsafe gallery paths. Gallery files are read locally and never modified; the plugin does not fetch remote images to validate their contents. Independently of Image-Popup, OpenGraph cannot guarantee an image is publicly fetchable by social crawlers or compliant with a third-party plugin's own directory restrictions. Avoid publishing private article data in metadata overrides.

See [SECURITY.md](../../SECURITY.md), [README.md](../../README.md) and [docs/CONFIGURATION.md](../../docs/CONFIGURATION.md) for security boundaries, priorities and configuration.

## Building from the source repository

The repository includes `build.py` and [BUILD.md](../../BUILD.md). From a local checkout, run `python build.py` (or `python3 build.py`) to produce the installer ZIP in `dist/`. The build uses an explicit allowlist to keep repository metadata and private test material out of the installation package.

## Release integrity

Publish this release under the GitHub tag **`v1.1.0`** and attach **`plg_system_opengraph-1.1.0.zip`** as an asset. Do not silently replace an already published stable archive; issue a new version for subsequent changes. A SHA-256 checksum can be supplied for download verification.

## License and disclaimer

Licensed under **GPL-3.0-or-later**, with the unmodified GPLv3 license text in [LICENSE](../../LICENSE). Please read [DISCLAIMER.md](../../DISCLAIMER.md) for the applicable software disclaimer. This software is provided **"AS IS"**, without warranty of any kind.
