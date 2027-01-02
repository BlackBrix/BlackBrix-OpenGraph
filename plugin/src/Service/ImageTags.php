<?php
/**
 * Read Image-Popup tags and legacy modal galleries without running third-party plugins.
 * No image files are changed, thumbnails are never generated.
 * @license GPL-3.0-or-later
 * SPDX-License-Identifier: GPL-3.0-or-later
 */
namespace BlackBrix\Plugin\System\OpenGraph\Service;

defined('_JEXEC') or die;

final class ImageTags
{
    // Match separators in place. Candidate offsets must refer to the original
    // article bytes so that HTML, JCE and shortcode images sort together.
    private const EXTRA_SPACE = '(?:\xC2\xA0|\xE2\x80\xAF|&(?:nbsp|NonBreakingSpace|\#0*(?:160|8239)|\#x0*(?:a0|202f));)';
    public const TAG_SPACE = '(?:\s|' . self::EXTRA_SPACE . ')';

    private const IMAGE_MIMES = [
        'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png',
        'gif' => 'image/gif', 'webp' => 'image/webp',
    ];
    private const MAX_ENTRIES = 10000;
    private const MAX_FILE_BYTES = 83886080; // 80 MiB (Image-Popup's file limit).
    private const MAX_PIXELS = 60000000; // Conservative default used by Image-Popup.

    /** Remove padding only. Never collapse spaces inside a filename. */
    public static function trimPath(string $value): string
    {
        $space = self::TAG_SPACE;
        $value = preg_replace('~\A' . $space . '++|' . $space . '++\z~i', '', $value) ?? $value;
        return mb_trim($value, encoding: 'UTF-8');
    }

    /** Encode literal filename spaces without re-encoding existing percent escapes. */
    public static function encodeSpaces(string $url): string
    {
        return preg_replace_callback(
            '~\p{Zs}+~u',
            static fn (array $match): string => rawurlencode($match[0]),
            $url
        ) ?? $url;
    }

    /**
     * Accept quoted image attributes in old modal tags, including unpaired
     * opening tags. Ignore image-like text inside other quoted attributes.
     */
    public static function modalImage(string $attributes): ?string
    {
        $space = self::TAG_SPACE;
        if (!preg_match('~=' . $space . '*(?:"|\')~i', $attributes)) {
            $attributes = html_entity_decode($attributes, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }
        $pattern = '~(?:"[^"]*"|\'[^\']*\')(*SKIP)(*F)|(?:^|' . $space . ')image'
            . $space . '*=' . $space . '*(["\x27])(.*?)\1~is';
        return preg_match($pattern, $attributes, $match) ? self::trimPath($match[2]) : null;
    }

    /**
     * Tolerate editor separators in link and image markup on the DOM input
     * copy only. Protect quoted values and keep the original byte offsets.
     */
    public static function htmlForImages(string $html): string
    {
        if (!preg_match('~' . self::EXTRA_SPACE . '~i', $html)) {
            return $html;
        }
        $quoted = '"[^"]*"|\'[^\']*\'';
        $tags = '~<([a-z][a-z0-9:-]*)(?:' . $quoted . '|[^<>"\']++)*>~i';
        return preg_replace_callback($tags, static function (array $tag) use ($quoted): string {
            if (!in_array(strtolower($tag[1]), ['a', 'img'], true)) {
                return $tag[0];
            }
            // Only replace syntax gaps. A space inside an unquoted filename
            // followed by ordinary filename text must remain part of the URL.
            $gap = '~(?:' . $quoted . ')(*SKIP)(*F)|' . self::EXTRA_SPACE
                . '(?=' . self::TAG_SPACE . '*(?:[a-z_:][a-z0-9_.:-]*' . self::TAG_SPACE . '*=|[="\x27>]|/>))~i';
            return preg_replace_callback(
                $gap,
                static fn (array $m): string => str_repeat(' ', strlen($m[0])),
                $tag[0]
            ) ?? $tag[0];
        }, $html) ?? $html;
    }

    /**
     * Return eligible candidates with source-text offsets. The text-image
     * detector combines these with legacy {modal}, JCE and HTML candidates.
     * @return list<array{offset:int,url:string,alt:string,galleryPath?:string}>
     */
    public static function candidates(
        string $html,
        bool $detectPopup,
        bool $detectGallery,
        string $joomlaRoot,
        string $joomlaUrlPath,
        bool $detectModal = false
    ): array {
        $scanModal = $detectModal && stripos($html, '{modal') !== false && stripos($html, 'gallery') !== false;
        if (!$scanModal && ((!$detectPopup && !$detectGallery) || stripos($html, '{image-') === false)) {
            return [];
        }

        // The same protected HTML contexts as Image-Popup's Tags::replace().
        // Consume complete tags first, so shortcode-looking attribute values
        // cannot be treated as article-body directives.
        $pattern = '~<!--.*?(?:-->|$)|<(head|script|style|textarea|pre|code|template|select|title|svg|math|noscript|iframe|xmp|a)\b(?:"[^"]*"|\'[^\']*\'|[^\'">])* >.*?</\1\s*>|<(?=[a-z/!?])(?:"[^"]*"|\'[^\']*\'|[^\'">])*>'
            . '|\{image-(popup|gallery)(?=' . self::TAG_SPACE . '|\})([^{}]{0,4096})\}';
        if ($scanModal) {
            $pattern .= '|\{modal(?=' . self::TAG_SPACE . ')([^{}]{1,4096})\}';
        }
        $pattern .= '~isx';
        if (!preg_match_all($pattern, $html, $matches, PREG_OFFSET_CAPTURE | PREG_SET_ORDER | PREG_UNMATCHED_AS_NULL)) {
            return [];
        }

        $candidates = [];
        foreach ($matches as $match) {
            if (isset($match[4][0])) {
                // Look ahead for the next modal boundary without consuming the
                // label. Other Joomla tags inside the label are independent.
                $after = $match[0][1] + strlen($match[0][0]);
                if (!preg_match('~\{(/modal' . self::TAG_SPACE . '*\}|modal\b)~i', substr($html, $after, 4096), $boundary)
                    || $boundary[1][0] !== '/') {
                    continue;
                }
                $kind = 'modal';
            } elseif (isset($match[2][0])) {
                $kind = strtolower($match[2][0]);
            } else {
                continue;
            }
            if (($kind === 'popup' && !$detectPopup) || ($kind === 'gallery' && !$detectGallery)) {
                continue;
            }
            $attributes = self::attributes($match[4][0] ?? $match[3][0], $kind);
            if ($attributes === null) {
                continue;
            }
            if ($kind === 'popup') {
                $path = self::popupImage($attributes['image'], $joomlaUrlPath);
                if ($path === null) {
                    continue;
                }
                $candidates[] = [
                    'offset' => $match[0][1], 'url' => $path, 'alt' => $attributes['alt'] ?? '',
                ];
            } else {
                // Defer filesystem scanning until the candidate wins article
                // position order; later galleries need not touch the disk.
                $candidates[] = [
                    'offset' => $match[0][1], 'url' => '', 'alt' => '',
                    'galleryPath' => $kind === 'modal' ? $attributes['gallery'] : $attributes['path'],
                ];
            }
        }
        return $candidates;
    }

    /** Keep Image-Popup keys strict. Old modal galleries allow extra quoted options. */
    private static function attributes(string $text, string $kind): ?array
    {
        if (!preg_match('~=' . self::TAG_SPACE . '*(?:"|\')~i', $text)) {
            $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }
        // Keep entity handling inside quoted values separate from syntax.
        $space = self::TAG_SPACE;
        $attributePattern = '~\G' . $space . '+([a-z][a-z0-9_-]*)' . $space . '*='
            . $space . '*(?:"([^"]*)"|\'([^\']*)\')~i';
        $allowed = $kind === 'gallery'
            ? ['path', 'group', 'output', 'width', 'lazy']
            : ['image', 'width', 'group', 'alt', 'caption', 'lazy'];
        $out = [];
        $pos = 0;
        while ($pos < strlen($text)) {
            if (preg_match('~\G' . $space . '*\z~i', $text, offset: $pos)) {
                break;
            }
            if (!preg_match(
                $attributePattern,
                $text, $match, PREG_OFFSET_CAPTURE | PREG_UNMATCHED_AS_NULL, $pos
            )) {
                return null;
            }
            $key = strtolower($match[1][0]);
            if (array_key_exists($key, $out) || ($kind !== 'modal' && !in_array($key, $allowed, true))) {
                return null;
            }
            $value = html_entity_decode($match[2][0] ?? $match[3][0], ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $out[$key] = in_array($key, ['image', 'gallery', 'path'], true) ? self::trimPath($value) : $value;
            $pos += strlen($match[0][0]);
        }
        if ($kind === 'modal') {
            // A legacy image attribute remains the single-image detector's job.
            return !isset($out['image']) && trim($out['gallery'] ?? '') !== '' ? $out : null;
        }
        if ($kind === 'gallery') {
            if (trim($out['path'] ?? '') === '' || trim($out['group'] ?? '') === ''
                || !in_array(strtolower($out['output'] ?? 'all'), ['all', 'random', 'random_all'], true)) {
                return null;
            }
        } elseif (trim($out['image'] ?? '') === '') {
            return null;
        }
        if ((isset($out['width']) && !preg_match('/^[0-9]{1,5}$/D', $out['width']))
            || (isset($out['lazy']) && !in_array(strtolower($out['lazy']), ['yes', 'no'], true))) {
            return null;
        }
        return $out;
    }

    /**
     * Split a Joomla-relative path into literal filesystem segments and
     * URL-encoded segments. Leading ../ may reach, but not exceed, the public
     * host document root. Intermediate traversal and encoded separators fail.
     * @return array{fs:list<string>,url:list<string>}|null
     */
    private static function pathSegments(string $value, string $joomlaUrlPath): ?array
    {
        $value = self::trimPath(html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if ($value === '' || strlen($value) > 2048 || !preg_match('//u', $value)
            || str_starts_with($value, '/')
            || preg_match('~[\x00-\x1f\x7f\\\\:?#<>\[\]]~', $value)
            || preg_match('~%(?![0-9a-f]{2})~i', $value)) {
            return null;
        }
        $depth = count(array_filter(explode('/', trim($joomlaUrlPath, '/')), 'strlen'));
        $parents = 0;
        $regular = false;
        $filesystem = [];
        $url = [];
        foreach (explode('/', $value) as $component) {
            // Image-Popup permits redundant slashes and ./ in ordinary paths.
            if ($component === '' || $component === '.') {
                continue;
            }
            $decoded = rawurldecode($component);
            if ($decoded === '..' && $component === '..' && !$regular) {
                if (++$parents > $depth) {
                    return null;
                }
                $filesystem[] = '..';
                $url[] = '..';
                continue;
            }
            if ($decoded === '.' || $decoded === '..' || str_starts_with($decoded, '.')
                || preg_match('~[/\\\\:\x00-\x1f\x7f]~', $decoded)
                || !preg_match('//u', $decoded)) {
                return null;
            }
            $regular = true;
            $filesystem[] = $decoded;
            $url[] = rawurlencode($decoded);
        }
        if (!$regular) {
            return null;
        }
        return ['fs' => $filesystem, 'url' => $url];
    }

    private static function popupImage(string $value, string $joomlaUrlPath): ?string
    {
        $segments = self::pathSegments($value, $joomlaUrlPath);
        if ($segments === null || !self::isOriginal($segments['fs'])) {
            return null;
        }
        $extension = strtolower(pathinfo(end($segments['fs']), PATHINFO_EXTENSION));
        if (!isset(self::IMAGE_MIMES[$extension])) {
            return null;
        }
        return implode('/', $segments['url']);
    }

    /** Use the first valid ORIGINAL file, regardless of the frontend's random mode. */
    public static function galleryImage(string $relative, string $joomlaRoot, string $joomlaUrlPath): ?string
    {
        $segments = self::pathSegments($relative, $joomlaUrlPath);
        if ($segments === null || !self::isOriginal($segments['fs'])) {
            return null;
        }
        $root = realpath($joomlaRoot);
        if ($root === false || !is_dir($root)) {
            return null;
        }
        // The URL prefix and Joomla directory are mapped together: each
        // leading ../ ascends by one level, never beyond the host's document root.
        $depth = count(array_filter(explode('/', trim($joomlaUrlPath, '/')), 'strlen'));
        $publicRoot = realpath($depth > 0 ? dirname($root, $depth) : $root);
        if ($publicRoot === false) {
            return null;
        }
        $dir = $root;
        foreach ($segments['fs'] as $segment) {
            $dir = $segment === '..' ? dirname($dir) : $dir . '/' . $segment;
            // Reject symlink aliases for all existing components.
            if (is_link($dir)) {
                return null;
            }
        }
        $resolved = realpath($dir);
        if ($resolved === false || $resolved !== $dir
            || !str_starts_with($resolved . '/', rtrim($publicRoot, '/') . '/')
            || !is_dir($resolved) || !is_readable($resolved) || !is_executable($resolved)) {
            return null;
        }
        // Do not scan Joomla's system/private directories.
        $relativeToJoomla = str_starts_with($resolved, $root . '/')
            ? substr($resolved, strlen($root) + 1) : '';
        if ($relativeToJoomla !== '' && preg_match('~^(administrator|api|cache|cli|components|includes|layouts|libraries|modules|plugins|templates|tmp|language)(?:/|$)~i', $relativeToJoomla)) {
            return null;
        }
        $names = [];
        try {
            $seen = 0;
            foreach (new \FilesystemIterator($resolved, \FilesystemIterator::SKIP_DOTS) as $entry) {
                if (++$seen > self::MAX_ENTRIES) {
                    return null;
                }
                $name = $entry->getFilename();
                if (str_starts_with($name, '.') || $entry->isLink() || !$entry->isFile()
                    || !isset(self::IMAGE_MIMES[strtolower(pathinfo($name, PATHINFO_EXTENSION))])) {
                    continue;
                }
                $names[] = $name;
            }
        } catch (\Throwable) {
            return null;
        }
        usort($names, static fn (string $a, string $b): int => strnatcasecmp($a, $b) ?: strcmp($a, $b));
        $prefix = implode('/', $segments['url']);
        foreach ($names as $name) {
            $file = $resolved . '/' . $name;
            if (is_link($file) || !is_file($file) || !is_readable($file) || realpath($file) !== $file) {
                continue;
            }
            $bytes = @filesize($file);
            // Even a GIF needs ten bytes for its signature and both dimensions.
            if ($bytes === false || $bytes < 10 || $bytes > self::MAX_FILE_BYTES) {
                continue;
            }
            $info = @getimagesize($file);
            $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            if (!is_array($info) || ($info['mime'] ?? '') !== self::IMAGE_MIMES[$extension]
                || ($info[0] ?? 0) < 1 || ($info[1] ?? 0) < 1
                || $info[0] * $info[1] > self::MAX_PIXELS) {
                continue;
            }
            return rtrim($prefix, '/') . '/' . rawurlencode($name);
        }
        return null;
    }

    /** Exclude default/cache thumbnails, hidden files and dot segments. */
    private static function isOriginal(array $segments): bool
    {
        foreach ($segments as $segment) {
            if ($segment !== '..' && (str_starts_with($segment, '.')
                || strtolower($segment) === '_resized')) {
                return false;
            }
        }
        return true;
    }
}
