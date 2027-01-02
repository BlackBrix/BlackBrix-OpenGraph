# BlackBrix OpenGraph v1.1.3

This maintenance release fixes a case where text inside nested plugin blocks could appear in a social media description. It also updates plugin registration and article queries for Joomla 5 and 6.

## Changes

- The plugin manifest now supplies the version date (2026-12-26) to Joomla's extension manager.
- The default description filter now removes the whole outer block even when an inner block uses the same tag name. The optional setting to keep enclosed text still works.
- The service provider supplies the plugin configuration and injects the database. Queries use `createQuery()` and the driver’s UTC date format.
- The gallery reader skips files too short to contain image dimensions. Image priorities, original image selection and all 13 configuration fields remain unchanged.

## Update

1. Back up the site. If an older installation contains personal files in the plugin’s `docs/` directory, move them outside the plugin directory before updating. Joomla may remove that directory.
2. Install **plg_system_opengraph-1.1.3.zip** through **System → Install → Extensions**. Direct updates from 1.1.0, 1.1.1 and 1.1.2 preserve saved settings.
3. Clear cached pages and check the article source for `og:description`, `twitter:description` and the expected images. A social network may retain an older preview in its own cache.

## Compatibility

Joomla 5.4.x and 6.2.x with PHP 8.4.x or 8.5.x. Local tests used Joomla 5.4.12 and 6.2.2, PHP 8.5.14 and MariaDB 11.8.9. Backward Compatibility 6 was disabled on Joomla 6.

GitHub tag `v1.1.3`. Licensed under GPL-3.0-or-later. See the bundled LICENSE for details.
