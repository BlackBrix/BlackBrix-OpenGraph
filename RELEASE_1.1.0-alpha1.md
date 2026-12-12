# BlackBrix OpenGraph 1.1.0-alpha1 — Pre-release

**Status:** Test version; not a stable or production-certified release. **License:** GPL-3.0-or-later.

## New

- `{image-popup}` original-picture recognition, including the optional `alt`, independent of thumbnail generation.
- `{image-gallery}` original-picture recognition from the first valid filename in natural alphabetic order, never randomized by `output` mode.
- Two independent backend detection switches, with German and English descriptions and inline help.
- No runtime coupling to BlackBrix Image-Popup, no new database tables and no thumbnail generation.

## Preserved compatibility

Existing `{opengraph_text}`, `{opengraph_pic}`, Joomla article pictures, `{modal}`, JCE popup links, ordinary `<img>` detection, fallback logic, and metadata priorities remain unchanged. Joomla system plugin identity `system/opengraph` remains the same. Updating from 1.0.8 is intended to retain saved settings.

## Packaging

Use `plg_system_opengraph-1.1.0-alpha1.zip` for installation, not GitHub's automatic source archive. Source comes with the reproducible `build.py`, `BUILD.md`, `LICENSE`, `DISCLAIMER.md`, and standard security and usage documentation. Internal server/test data are not included.

## Test status

PHP syntax and independent local parser/gallery/security checks performed with PHP 8.4. Integration tests on Joomla 5.4.x and Joomla 6.2.x (with and without Backward Compatibility 6), as well as PHP 8.5.x, **are still required**. The unchanged historical functions were previously tested in version 1.0.8; new release behavior must be validated on the target installations.

## Suggested checks

Update over 1.0.8; verify preserved settings and German/English inline help. Test multiple parameter orders and quoting, UTF-8 and HTML entities, original pictures with and without `alt`, public parent-directory paths, natural gallery sorting in all three modes, empty/invalid galleries, mixed legacy `{modal}`/JCE/HTML tags, priority switches, article descriptions and denied content. Verify absent thumbnails and no unexpected changes to article body.
