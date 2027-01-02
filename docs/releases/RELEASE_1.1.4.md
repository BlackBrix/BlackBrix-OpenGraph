# BlackBrix OpenGraph v1.1.4

Released 2027-01-02 · Joomla 5.4.x and 6.2.x · GPL-3.0-or-later

## Image selection and descriptions

Editors can insert non-breaking spaces that look like ordinary spaces. In 1.1.3, a non-breaking space immediately after `image-popup` or `image-gallery` could cause OpenGraph to skip the image and include the raw tag in the social description.

Version 1.1.4 recognizes U+00A0, `&nbsp;`, `&#160;` and `&#xA0;` alongside ordinary spaces. It applies the same separator rules when cleaning descriptions for Open Graph and Twitter/X. Image source priorities and gallery sorting stay the same.

Legacy modal images and galleries now accept the same separators as the newer tags. OpenGraph also handles narrow non-breaking spaces and tolerates misplaced separators in HTML image and JCE link attributes on its metadata copy. Use normal spaces for valid HTML.

Surrounding spaces are removed from picture overrides, Joomla image fields, fallback images and paths found in article text. Spaces within filenames are preserved. For example, a regular space becomes `%20` and a non-breaking space becomes `%C2%A0`. No database migration or article edits are required.

## Updating

1. Back up your site. If an older version installed a `docs/` folder inside the plugin directory, move any personal files out of that folder before updating.
2. Upload **plg_system_opengraph-1.1.4.zip** through **System → Install → Extensions**. You can update directly from versions 1.1.0 through 1.1.3. Existing settings are preserved.
3. Clear the page cache and inspect the article's HTML source for `og:image`, `twitter:image` and both descriptions. You can leave the saved article text unchanged.

## Building from source

The repository now keeps the plugin in `plugin/`, release notes in `docs/releases/` and standalone regression tests in `tests/`. Run `python3 build.py` from the repository root to create the Joomla installer in `dist/`. The installer retains its original layout.

GitHub tag `v1.1.4`. See LICENSE for the complete GPLv3 license text.
