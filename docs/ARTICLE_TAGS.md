# Article-specific tags: `{opengraph_text}` and `{opengraph_pic}`

BlackBrix OpenGraph recognizes two **optional** metadata-only directives in Joomla article content. Put either tag in the **introtext** or **fulltext** field. Neither is required for ordinary articles; the plugin generates metadata automatically when no override is present.

## A custom social-media description

```text
{opengraph_text}
A concise, publicly shareable summary of this article.
{/opengraph_text}
```

The text between the tags is used as the source for **both** `og:description` and `twitter:description`. HTML formatting is removed and whitespace is normalized. The two length settings still apply separately.

For example, with Open Graph length 80 and Twitter/X length 120, a longer custom text is truncated independently for each. An extra ellipsis (`…`) is added if shortening is necessary.

You can include simple HTML formatting inside the block, but prefer plain text. **Always use public information**: social metadata can be collected by crawlers and pasted into other websites.

## A custom image

```text
{opengraph_pic}
images/social/spring-festival.jpg
{/opengraph_pic}
```

The path is resolved relative to the **Joomla installation URL**, independent of the current article URL. Leading `../` can also reference a public image outside the Joomla directory **on the same host/origin**, without going above the domain root. Examples:

| Joomla installation | Tag content | Generated image URL |
| --- | --- | --- |
| `https://example.org/` | `images/social/photo.jpg` | `https://example.org/images/social/photo.jpg` |
| `https://example.org/joomla/` | `images/social/photo.jpg` | `https://example.org/joomla/images/social/photo.jpg` |
| `https://staging.example.org/cms/` | `images/social/photo.jpg` | `https://staging.example.org/cms/images/social/photo.jpg` |
| `https://example.org/joomla/` | `../shared/photo.jpg` | `https://example.org/shared/photo.jpg` |
| `https://example.org/sites/joomla/` | `../../shared/photo.jpg` | `https://example.org/shared/photo.jpg` |

Supported extensions: `.jpg`, `.jpeg`, `.png`, `.gif`, `.webp`, `.avif`. Use a path to a file already accessible through your website. The plugin does **not** upload or verify the image itself.

Do **not** use a full URL, a leading `/`, a filesystem path, or a fragment identifier. Only **leading, literal** `../` segments are allowed, and only while they stay within the domain URL root. Encoded `..`, intermediate `..` segments (e.g. `images/../photo.jpg`) and attempts to climb above `/` are rejected. The image should be reachable without logging in if public social-media previews should display it.

**Important:** An explicit picture tag has absolute priority. Even an **empty or invalid** picture override disables fallback and normal image detection for that article; no image tags are generated. Remove the entire `{opengraph_pic}` block if you want to return to automatic selection.

## Spacing in image paths

The editor may add spaces around a path. OpenGraph trims those spaces before validating a picture override or selecting an image. If a full article image field contains only spaces, the intro image can supply the picture. An explicitly empty `{opengraph_pic}` continues to suppress other image sources.

For a file named `July Fair.jpg`, both `images/July Fair.jpg` and `images/July%20Fair.jpg` yield the same path. A non-breaking space *inside* the filename refers to a different file. OpenGraph encodes its UTF-8 bytes as `%C2%A0`. The same distinction applies to directory names during gallery lookup.

## Automatic detection of `{modal}` images

The existing **Detect legacy {modal} images and galleries** backend option supports
parent-directory image paths without requiring an explicit `{opengraph_pic}`.
For Joomla installed at `https://example.org/cms/`:

```text
{modal image="../shared/photos/gallery-image.jpg" group="gallery"}{/modal}
```

This produces `https://example.org/shared/photos/gallery-image.jpg` when the
image is selected by automatic detection. The `group` attribute has no effect
on the selected URL, and the closing `{/modal}` tag does not prevent detection.
Enable both **Detect images in article text** and the `{modal}` detector.
Native Joomla article images still have higher priority.

**Test domains and staging sites:** Relative image paths use the origin of the
Joomla site where the plugin is installed. For instance, on
`https://staging.example.org/cms/`, the same image path resolves to
`https://staging.example.org/shared/photos/gallery-image.jpg` — not to
`https://example.org/shared/photos/gallery-image.jpg`. The plugin does not
check that the file exists. This automatic `{modal}` behavior predates 1.0.8.

## Legacy modal galleries (since 1.1.1)

```text
{modal gallery="images/photos/event"}{/modal}
{modal thumbnail-width='160' gallery='../shared/Summer &amp; Autumn/'}View photos{/modal}
```

Enable **Detect images in article text** and **Detect legacy {modal} images and galleries**. The separate `{image-gallery}` switch may remain off. Use a quoted local directory and the closing `{/modal}` tag. Extra quoted parameters are allowed in any order. A short label may include other Joomla tags. Do not nest modal tags. An explicit `image` parameter retains single-image handling.

The first suitable JPEG, PNG, GIF or WebP original in natural filename order wins. Hidden files, links, subfolders and `_resized` directories are excluded. Use a path relative to Joomla, including permitted leading `../` for public sibling directories. Absolute paths and remote URLs are unsupported for galleries. If a folder is missing, empty or rejected, OpenGraph tries the next source. The article title supplies the alternative text.

## Automatic detection of HTML images and JCE popups

The normal HTML image and JCE popup detectors also support parent-directory
paths relative to the Joomla installation URL:

```html
<img src="../shared/photos/gallery-image.jpg" alt="Gallery photo">
```

A JCE popup can link to the full-sized image while displaying a thumbnail:

```html
<a class="jcepopup" href="../shared/photos/gallery-image.jpg">
  <img src="images/photos/thumbnail.jpg" alt="Gallery photo">
</a>
```

For Joomla installed at `https://example.org/cms/`, the popup target resolves
to `https://example.org/shared/photos/gallery-image.jpg`. Enable the parent
**Detect images in article text** option and the corresponding JCE or HTML
image detector. The popup link (`href`) takes precedence over its thumbnail
when JCE detection is enabled. These behaviors are unchanged from 1.0.7.

## Using both directives together

```text
<p>Normal article introduction that visitors can read.</p>

{opengraph_text}
A short public description specifically for Facebook and Twitter/X.
{/opengraph_text}

{opengraph_pic}
images/social/preview.jpg
{/opengraph_pic}

<p>More normal article text here.</p>
```

On a normal supported Joomla article render, the plugin removes the **entire contents** of these two directive blocks before display and removes surrounding empty `<p>` or `<div>` wrappers when possible. The rest of the article is not changed in the database.

## Priority, duplicates and invalid syntax

- An override in **introtext** is preferred to an override of the same type in **fulltext**, provided it is a complete, syntactically valid pair. If an override in introtext is empty or its image path is invalid, it still takes priority over the one in fulltext. Remove it to select the fulltext override.
- Only correctly matched pairs such as `{opengraph_text}...{/opengraph_text}` are interpreted. Avoid nesting overrides inside each other.
- A mismatched or incomplete directive remains visible in saved/rendered content rather than consuming unrelated text. Fix the markup in the article editor.
- Do not hide overrides in HTML comments: they are ignored.
- Normal article images, `{modal}` images and the configured fallback are ignored once an explicit picture override exists.
- Other content plugins may run independently. The plugin can remove its own valid directives only where Joomla or the module actually dispatches `onContentPrepare` for a supported article context.

## Privacy and third-party content plugins

Since **v1.0.7**, the safe default removes unknown **paired** plugin directives and the content inside those blocks from **automatically generated descriptions**. This protects against a common accidental-disclosure case where another plugin hides content from guests.

For example:

```text
Public introduction. {members}This section is members-only.{/members} Public conclusion.
```

With the default setting, the automatic description includes the public introduction and conclusion, **not** the members-only text.

This is not a universal content-access evaluator; arbitrary third-party plugins may use different syntax. For articles with mixed public/restricted content, specify an explicit public `{opengraph_text}` rather than switching on the unsafe compatibility option.

## Troubleshooting

**The text or image override does not work.** Check that the opening and closing tag names match, the article is accessible to the visiting user, the article is published and the plugin is enabled. For an image, verify that the path resolves from the Joomla installation URL to a public image on the same origin; the plugin does not test whether the file exists.

**A social network still shows an old preview.** Social networks cache metadata; verify the page's current HTML source first and then use that platform's cache-refresh tool if available.

**Tags remain visible in an article module.** That module may not trigger Joomla's `onContentPrepare` event. The plugin does not rewrite the output of modules that skip the event.

**A page has duplicate `og:` tags.** Disable other SEO/social-metadata generators that write the same tags and clear page caches.


## Image-Popup tags and gallery migration (introduced in v1.1.0)

Image-Popup directives provide automatic image candidates without replacing explicit OpenGraph overrides:

```text
{image-popup image="images/photos/Public Square.jpg" width="160" group="Summer" alt="Town square" caption="Summer"}
{image-gallery path="images/photos/summer" group="Summer" output="random_all"}
```

- OpenGraph reads `image` from `{image-popup}` as the **original** image URL. `alt` becomes the image alt text, but `caption` is not used as the page description.
- The image-gallery directory is scanned locally, without following subdirectories or symlinks. The first valid original by natural filename order is used consistently for `all`, `random` and `random_all`.
- Paths are Joomla-installation-relative and may use leading `../` to reach a public sibling directory on the same origin. Gallery file access also requires that its disk path maps to that public URL.
- The two new detectors have separate Yes/No backend switches under the article-text master switch.
- All legacy `{modal}` and JCE popup detection remains available during the article migration. Source candidates within a field are ordered by their actual position in the saved article text.
- An explicit `{opengraph_pic}` always overrides any automatic image source. It also suppresses fallback when invalid, by design.
- Only valid tags in the article text (not HTML comments, code/pre blocks, or markup attributes) are considered.
