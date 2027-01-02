# Security — BlackBrix OpenGraph

## Supported Versions

- **1.1.4** is the current stable release.
- **1.1.1** introduced support for legacy modal galleries.
- **1.1.0** introduced Image-Popup support. Maintainer-reported functional and regression tests passed on Joomla 5.4.x / PHP 8.4.x and Joomla 6.2.x / PHP 8.5.x; **Backward Compatibility 6 was disabled in all Joomla 6 tests**.
- **1.1.0-alpha1 / 1.1.0-alpha2:** superseded test releases; update to the stable version.
- **1.0.8:** preceding stable release with maintainer-run Joomla 5/6 tests.

Apply the latest security updates for Joomla, PHP and the web server.

## Security Measures

Article metadata is gathered only after access and publication checks for the current Joomla user, including authorized view levels, category and ancestor access, publication windows, and active content language when the language filter is enabled. The default description filter removes recognized pairs of foreign shortcodes and their contents, including nested pairs of the same name. Use only public material in explicit overrides. Check the generated metadata before sharing a page.

Explicit `{opengraph_pic}` accepts only local relative image URLs, including limited leading literal `../` segments. Invalid overrides do not fall back to another source. The new `{image-popup}` reader validates tag parameters and local relative original paths; it does not fetch image files. The shared `{image-gallery}` and `{modal gallery="..."}{/modal}` reader checks a local directory against its public URL root, excludes hidden names, symlinks, `_resized` and common Joomla system directories, validates extension/MIME/dimensions, and stops at the first valid original in natural order. It does not recursively scan, create files, use remote requests or introduce database tables.

Image-Popup and legacy gallery scanning ignores HTML comments, attributes and code-like/hidden HTML containers. All input-derived meta attribute values are HTML-escaped when emitted. The modal switch controls legacy images and galleries together. The Image-Popup switches are independent.

## Deployment Recommendations

Disable other Open Graph generators to avoid duplicate metadata. Configure a trusted canonical origin and a strict web-server Host allowlist. Keep fallback images and user-supplied article descriptions public. Use the plugin on a test environment and maintain recent backups before upgrading.

## Reporting a Vulnerability

Contact the repository maintainer privately using the contact method on the GitHub project/profile. Do not publish private data or exploit details before the maintainer has assessed the report.

## Security Limitations

Joomla remains the authoritative source of access rules and routing. Other plugins can enforce additional per-shortcode visibility that OpenGraph cannot interpret. Gallery files are examined locally but public HTTP access, web-server access rules, social-network caching and accepted platform image dimensions are not guaranteed. The gallery scanner does not import the Image-Popup plugin's **custom** allowed roots or size options; a URL may exist even if Image-Popup would refuse to render it. The physical Joomla installation and public URL paths must map consistently when using `../`. Image-Popup can be uninstalled or disabled without affecting this independent scanner.

Automatic HTML, JCE and legacy single-image detection may accept HTTP(S) URLs without inspecting remote content. Gallery scans allow up to 10,000 directory entries, 80 MiB and 60 million pixels per image. No guarantee is given for unusually large directories or all possible image formats.

This plugin has not undergone a formal security audit or penetration test.
