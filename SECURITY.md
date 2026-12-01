# Security notes — BlackBrix OpenGraph

BlackBrix OpenGraph is a Joomla system plugin that generates public-facing metadata. Please use the latest stable Joomla and PHP security updates and secure your web-server configuration.

## Access control

For direct article metadata extraction, the plugin checks the current Joomla identity's authorized view levels, article and category access/status, the category ancestor chain, publish dates and active content language when the Joomla language filter is enabled. Guest and authorized-user behavior was verified on Joomla 5.4.10 and Joomla 6.2.x in the v1.0.7 release test.

**Limit:** Joomla's own controller/view/router remains the authoritative access-control layer. Other extensions might expose data through separate routes or renderers; this plugin cannot enforce their independent permissions.

## Content directives and privacy

Unknown paired Joomla-style plugin blocks are removed **including their contents** from automatic descriptions by default. The setting **Keep text inside foreign plugin blocks (unsafe)** restores the former behavior only if explicitly enabled. This is intentionally not a complete parser for every third-party content plugin.

`{opengraph_text}` is an **explicit public override**; do not place confidential text inside it. Metadata may be fetched by social-media crawlers and shared beyond the original article page.

## Image handling

`{opengraph_pic}` accepts paths relative to the Joomla installation URL, including leading literal `../` segments if the resulting URL stays at or below the **same origin’s domain root**. It rejects external/scheme URLs, encoded or intermediate traversal, traversal above the domain root and unrecognized image extensions. This is URL-only validation: a sibling URL directory may be outside the Joomla filesystem directory, but is still addressed through the same website origin. General automatic detection can still use ordinary HTTP(S) image URLs from saved article markup. The plugin does not download, scan, validate the MIME type, verify the image is publicly readable or guarantee image dimensions.

A configured canonical site origin can limit reliance on client-supplied hostnames; it does not replace a properly configured server `Host` allowlist.

## Reporting issues

If you suspect an information disclosure or another security issue, please contact the repository maintainer privately through the contact method listed on the GitHub profile or project website. Avoid posting exploit details or sensitive data in a public GitHub issue until the maintainer can assess the report.

## Test scope

Internal developer tests cover parser behavior, URL handling, event contexts and SQL query guards; these scripts and local fixtures are maintained outside the public source repository. Joomla 5/6 functional regressions and guest/member article views were tested separately by the maintainer. These tests do not constitute a formal penetration test or security certification.
