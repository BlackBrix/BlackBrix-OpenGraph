# BlackBrix OpenGraph — backend configuration reference

This guide describes all settings available in **System - BlackBrix OpenGraph 1.1.4** under the plugin's **OpenGraph settings** fieldset. Settings are saved in Joomla and survive normal updates.

## The basic settings

### 1. Fallback image

- **Default:** empty
- **Type:** text field
- **Example:** `images/social/site-preview.jpg`

This is the image used when an article has no higher-priority image, and on non-article pages such as the homepage or category pages. The path is relative to the Joomla installation root. If Joomla is installed at `https://example.org/joomla/`, the example becomes `https://example.org/joomla/images/social/site-preview.jpg`.

If you leave this blank and an article has no suitable image, the plugin omits `og:image` and `twitter:image` and emits `twitter:card=summary`. This is optional: no fallback image is required.

### 2. Facebook Page ID

- **Default:** empty
- **Type:** text field
- **Example:** `123456789012345`

Emits `fb:pages` if the configured value contains digits only. This should be a Facebook **Page ID**, not a page URL, profile name or Facebook App ID. Leave blank to omit the meta tag.

### 3. Canonical site origin (optional)

- **Default:** empty
- **Type:** URL field
- **Example:** `https://example.org`

Sets the trusted **scheme, hostname and optional port** for generated `og:url` and local image links. **Do not include a Joomla directory path**. For example, even when Joomla is installed in `/joomla/`, enter `https://example.org`, not `https://example.org/joomla/`.

The plugin preserves relevant Joomla path/query parts. Leave it blank to use Joomla's site root. On servers that accept arbitrary HTTP Host headers, a trusted canonical origin (and proper web-server hostname restrictions) reduces the chance of untrusted hostnames appearing in generated metadata. It does not rewrite deliberately absolute third-party image URLs.

### 4. Keep text inside foreign plugin blocks (unsafe)

- **Default:** **No** (recommended)
- **Type:** Yes/No switch

**No:** Removes both the directives and the inner text from paired third-party plugin blocks in **automatically generated descriptions**. For example:

```text
Visible introduction. {members}Restricted text{/members} Visible ending.
```

becomes:

```text
Visible introduction. Visible ending.
```

**Yes:** Removes the `{members}` / `{/members}` instructions but retains the text between them. This restores the older v1.0.6-style behavior and can expose text that another plugin would normally hide. Only set this to Yes when you know **all** these blocks contain public text.

Nested pairs of the same name are removed as one block by default. An unclosed recognized access-control tag can also hide the remaining text from the description. The plugin cannot interpret arbitrary content plugins' access rules. This option affects automatic metadata extraction; it does **not** grant or revoke Joomla article access and does not rewrite the stored article. A public `{opengraph_text}` override is safer when the visible content includes access-restricted plugin blocks.

## Article image detection

### 5. Detect Joomla article images

- **Default:** **Yes**

**Yes:** In a full Joomla article view, selects the configured `image_fulltext` (Full Article Image) first. If no full article image is configured, it uses `image_intro` (Intro Image). The image alt text is taken from the matching image field. These native article images have priority over images detected in the article text. This rule is separate from the introtext/fulltext priority used for detecting images embedded in article text.

**No:** Ignores both configured Joomla article-image fields for social metadata. It does not remove the images from the rendered article.

### 6. Detect images in article text

- **Default:** **Yes**

This is the **master switch** for options 7–11. If this option is **No**, the `{image-popup}`, `{image-gallery}`, `{modal}`, JCE popup and HTML image detectors are all disabled, regardless of their own saved values. The individual switches are shown only while this master option is enabled.

### 7. Detect `{image-popup}` tags

- **Default:** **Yes**

Parses the original path in the `image` parameter of a valid `{image-popup image="images/photo.jpg" ...}` directive. Supports both quote styles, flexible parameter order, HTML entities, UTF-8 paths, and leading `../` up to the public website root. The optional `alt` value is used as the image alt text; captions never replace the article description. `_resized` thumbnails and unsupported or unsafe paths are not selected.

### 8. Detect `{image-gallery}` tags

- **Default:** **Yes**

Requires valid `path` and `group` attributes. Scans only one readable local public directory for eligible, non-hidden JPEG, PNG, GIF or WebP originals. Sorts filenames naturally and picks the first valid image. The gallery modes `all`, `random` and `random_all` never randomize OpenGraph. Does not read nested folders or symbolic links. Needs filesystem-to-public-URL mapping and does not depend on the Image-Popup plugin or its settings. Image-Popup may apply additional custom directory and image-size restrictions which OpenGraph does not import.

### 9. Detect legacy {modal} images and galleries

- **Default:** **Yes**

Finds images in saved article text using a directive such as:

```text
{modal image="images/photos/example.jpg" title="My photo"}{/modal}
{modal gallery="images/photos/event" thumbnail-width="160"}{/modal}
```

Additional parameters are allowed. The directive's `image` attribute supplies the original image path. It is not necessary for the modal itself to be executed during metadata extraction.

For a paired `{modal gallery="..."}{/modal}` directive the plugin reads the first suitable local original in natural filename order using the same file checks as option 8. No group is required. Option 9 controls both legacy forms even when option 8 is off. Option 6 must be enabled.

### 10. Detect JCE popup image links

- **Default:** **Yes**

Looks for an image enclosed in an anchor with the class `jcepopup`. If the link's `href` points to an eligible image, the link target is used as the sharing image rather than the thumbnail. For example:

```html
<a class="jcepopup" href="images/photos/large.jpg"><img src="images/photos/thumb.jpg" alt="Photo"></a>
```

This detection works on article text saved in the database; it does not require runtime JavaScript.

### 11. Detect HTML img elements

- **Default:** **Yes**

Finds `<img src="...">` images in saved article text. When an ordinary link points directly to a supported image, OpenGraph uses its `href`. Otherwise it uses the stored `src` URL. If JCE recognition is disabled, an image inside a JCE popup uses `src` while HTML image detection remains enabled. The image's `alt` text may be reused for `og:image:alt` and `twitter:image:alt`.

Images in HTML comments, scripts, styles, templates and this plugin's own valid metadata-only blocks are not considered. Text-image candidates are generally considered in document order, with the Joomla intro-display setting affecting whether introtext or fulltext gets priority.

## Description length settings

### 12. Open Graph description length

- **Default:** **200**
- **Allowed:** 1–2000

Limits `og:description` to the configured number of UTF-8 characters. If shortening is necessary, the plugin appends a typographical ellipsis (`…`); thus a value of 200 can yield **201 characters including the ellipsis**.

### 13. Twitter/X description length

- **Default:** **200**
- **Allowed:** 1–2000

Applies the same rule **independently** to `twitter:description`. You can use different lengths for the two platforms; for example 160 and 220.

Both limits also apply to `{opengraph_text}` overrides. HTML tags and Joomla-style directives are removed from automatically generated descriptions.

### Picture overrides outside the Joomla directory (v1.0.8)

When Joomla is installed at `https://example.org/joomla/`, use
`{opengraph_pic}../shared/photos/image.jpg{/opengraph_pic}` to link to
`https://example.org/shared/photos/image.jpg`. This is resolved relative to the
Joomla installation URL (not the article URL). Leading `../` steps may climb to,
but not above, the domain root. External URLs, a leading `/`, encoded or
intermediate traversal and URL schemes remain unsupported.

**Automatic `{modal}` recognition:** An existing `{modal image="../shared/image.jpg"
group="gallery"}{/modal}` directive also resolves its image relative to the
Joomla installation URL when automatic text-image detection and modal
recognition are enabled. Its `group` attribute has no effect on the detected
URL. Joomla intro/full images take precedence over a modal; use an explicit
`{opengraph_pic}` to override that priority. On a different subdomain,
`../` remains relative to that subdomain, not the primary site's domain.

**Automatic HTML and JCE images:** The existing `<img src="../shared/image.jpg">`
and `<a class="jcepopup" href="../shared/image.jpg"><img ...></a>` detectors
also resolve relative parent paths. For JCE, the popup link (`href`) is preferred
over the thumbnail image (`src`) when JCE popup detection is enabled. Both require
the parent **Detect images in article text** option, and each requires its own
detection option. These behaviors are unchanged from v1.0.7.

## Image priority and common interactions

| Condition | Result |
| --- | --- |
| Valid `{opengraph_pic}` is present | Overrides every automatic source and fallback, even if image detection switches are No |
| Empty or invalid `{opengraph_pic}` is present | No OG/Twitter image is produced for the article; fallback is intentionally suppressed |
| No explicit image, Joomla article image enabled/present | Uses native Joomla image |
| No native image, text detectors enabled | Selects the first eligible text image according to settings and article display priority |
| No article image selected, fallback configured | Uses fallback image |
| No article image or fallback | Omits image meta tags; sets `twitter:card=summary` |

For more examples see [Article tags](ARTICLE_TAGS.md).
