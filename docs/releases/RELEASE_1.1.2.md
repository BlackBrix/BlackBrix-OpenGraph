# BlackBrix OpenGraph v1.1.2

This maintenance release simplifies how the plugin selects images from saved HTML. A direct image link supplies the sharing image. For a standalone image, the plugin uses its stored `src` URL. Query parameters in that URL no longer override the selection.

- Existing JCE popup detection and the order of article image sources are preserved.
- Sites updating from 1.1.0 also gain support for paired `{modal gallery="images/photos/event"}{/modal}` tags. The existing modal switch controls legacy images and galleries.
- Both gallery formats use the first eligible original in natural filename order. They skip `_resized` directories.
- Documentation and release notes are available in the repository. The Joomla ZIP contains only the plugin files, manifest, translations and `LICENSE`.

## Update

Joomla removes the old documentation files and the plugin's `docs/` directory during the update. If you have stored your own files there, move them outside the plugin directory first.

Back up the site and install **plg_system_opengraph-1.1.2.zip** through **System → Install → Extensions**. You can upgrade directly from 1.1.0 or 1.1.1. Clear the Joomla cache and check the article page source. The update preserves existing settings and leaves articles unchanged.

If a page needs a specific sharing image, use a direct image link or an explicit `{opengraph_pic}images/share.jpg{/opengraph_pic}` override.

## Compatibility and license

Joomla 5.4.x and 6.2.x with PHP 8.4.x or 8.5.x. Backward Compatibility 6 is optional. The GitHub tag is `v1.1.2`.

GPL-3.0-or-later. See the bundled `LICENSE` file. This software is provided "AS IS", without warranty of any kind.
