# BlackBrix OpenGraph v1.1.1

This maintenance release adds support for legacy modal galleries on full Joomla article pages. Existing articles can keep their gallery tags during migration.

```text
{modal gallery="images/photos/event" thumbnail-width="160"}{/modal}
```

OpenGraph selects the first suitable original image in natural filename order. For example, `photo2.jpg` comes before `photo10.jpg`. The selection stays the same across page loads. An empty, missing or rejected directory lets the next eligible image win.

- The existing **Detect legacy {modal} images and galleries** setting covers both forms. The separate `{image-gallery}` switch controls only the newer syntax.
- Use a public local directory relative to Joomla. Leading `../` may reach a sibling directory within the site's URL root. OpenGraph never renders the gallery or creates thumbnails.
- Explicit picture overrides, full article images and intro images keep their priority. The stored text order still decides between eligible text sources.
- Legacy Fancybox thumbnail links are recognised by their common endpoint suffix and image parameter, independently of the parent directory.

## Installation and update

Download **plg_system_opengraph-1.1.1.zip** from the release assets. Back up the site, upload the installer through **System → Install → Extensions** and clear the Joomla cache. Existing settings are preserved. For a first installation, enable **System - BlackBrix OpenGraph** under **System → Manage → Plugins**.

The plugin targets Joomla 5.4.x and 6.2.x with PHP 8.4.x or 8.5.x. It requires no additional popup plugin. The GitHub tag is `v1.1.1`.

## License

GPL-3.0-or-later. The installer contains the complete license in `LICENSE`. This software is provided "AS IS", without warranty of any kind.
