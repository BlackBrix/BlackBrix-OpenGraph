<?php
/**
 * BlackBrix OpenGraph v1.1.4 - lightweight Joomla 5/6 system plugin.
 * @license GPL-3.0-or-later
 * SPDX-License-Identifier: GPL-3.0-or-later
 */
namespace BlackBrix\Plugin\System\OpenGraph\Extension;

defined('_JEXEC') or die;

use DOMDocument;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Event\Application\BeforeCompileHeadEvent;
use Joomla\CMS\Event\Content\ContentPrepareEvent;
use Joomla\Database\DatabaseAwareInterface;
use Joomla\Database\DatabaseAwareTrait;
use Joomla\Event\SubscriberInterface;
use BlackBrix\Plugin\System\OpenGraph\Service\ImageTags;

final class OpenGraph extends CMSPlugin implements SubscriberInterface, DatabaseAwareInterface
{
    use DatabaseAwareTrait;

    private const FALLBACK_IMAGE = '';
    // Legacy app ID intentionally omitted. Add only if currently required and valid.
    private const FACEBOOK_APP_ID = '';
    private const DESCRIPTION_LIMIT = 200;

    public static function getSubscribedEvents(): array
    {
        return [
            'onBeforeCompileHead' => 'addOpenGraph',
            'onContentPrepare' => 'stripFrontendOverrides',
        ];
    }

    /** Remove our private metadata directives from rendered article content. */
    public function stripFrontendOverrides(ContentPrepareEvent $event): void
    {
        $app = $this->getApplication();
        if (!$app->isClient('site') || $app->getInput()->getCmd('format', 'html') !== 'html') {
            return;
        }

        // Work only on article rendering contexts. Modules which never fire
        // onContentPrepare cannot be modified by this hook.
        $context = $event->getContext();
        if (!str_starts_with($context, 'com_content.')
            && !str_starts_with($context, 'mod_articles.')
            && !str_starts_with($context, 'mod_articles_news.')
            && !str_starts_with($context, 'mod_articles_category.')) {
            return;
        }
        $item = $event->getItem();
        if (!is_object($item)) {
            return;
        }
        foreach (['text', 'introtext', 'fulltext'] as $property) {
            if (isset($item->$property) && is_string($item->$property)) {
                $item->$property = $this->removeOverrideBlocks($item->$property);
            }
        }
    }

    /**
     * Parse only complete, correctly paired OpenGraph directives. A mismatch
     * invalidates that candidate instead of swallowing later article content.
     * Tags inside HTML comments are intentionally ignored.
     *
     * @return list<array{tag:string,start:int,length:int,content:string}>
     */
    private function overrideMatches(string $html): array
    {
        $pattern = '~\{(/?)(opengraph_(?:text|pic))' . ImageTags::TAG_SPACE . '*\}~i';
        if (!preg_match_all($pattern, $html, $tokens, PREG_OFFSET_CAPTURE | PREG_SET_ORDER)) {
            return [];
        }

        preg_match_all('~<!--.*?-->~s', $html, $comments, PREG_OFFSET_CAPTURE);
        $commentRanges = [];
        foreach ($comments[0] ?? [] as $comment) {
            $commentRanges[] = [$comment[1], $comment[1] + strlen($comment[0])];
        }

        $open = null;
        $blocks = [];
        foreach ($tokens as $token) {
            $start = $token[0][1];
            foreach ($commentRanges as [$from, $until]) {
                if ($start >= $from && $start < $until) {
                    continue 2;
                }
            }
            $tag = strtolower($token[2][0]);
            $closing = $token[1][0] === '/';
            if (!$closing) {
                if ($open === null) {
                    $open = ['tag' => $tag, 'start' => $start, 'contentStart' => $start + strlen($token[0][0]), 'valid' => true];
                } else {
                    // Nested directives are unsupported; keep them untouched.
                    $open['valid'] = false;
                }
                continue;
            }
            if ($open === null) {
                continue;
            }
            if ($tag !== $open['tag']) {
                // Wrong closer: do not match across it into another block.
                $open = null;
                continue;
            }
            if ($open['valid']) {
                $end = $start + strlen($token[0][0]);
                $blocks[] = [
                    'tag' => $tag,
                    'start' => $open['start'],
                    'length' => $end - $open['start'],
                    'content' => substr($html, $open['contentStart'], $start - $open['contentStart']),
                ];
            }
            $open = null;
        }
        return $blocks;
    }

    /** Introtext wins if both fields specify a valid block of the given type. */
    private function overrideBlock(string $intro, string $full, string $tag): ?string
    {
        foreach ([$intro, $full] as $field) {
            foreach ($this->overrideMatches($field) as $block) {
                if ($block['tag'] === $tag) {
                    return trim($block['content']);
                }
            }
        }
        return null;
    }

    /**
     * Remove complete directives. Only wrappers that contain nothing except
     * removed directives and whitespace are collapsed, including nested ones.
     * Other HTML and malformed directives are kept byte-for-byte.
     */
    private function removeOverrideBlocks(string $html): string
    {
        $blocks = $this->overrideMatches($html);
        if (!$blocks) {
            return $html;
        }
        // A temporary control character cannot appear in normal HTML markup.
        $marker = "\x1A";
        foreach (array_reverse($blocks) as $block) {
            $html = substr_replace($html, $marker, $block['start'], $block['length']);
        }
        $whitespace = ImageTags::TAG_SPACE . '*';
        $wrapped = '~<(p|div|span|strong|em|b|i)\b[^>]*>' . $whitespace
            . '(' . preg_quote($marker, '~') . '(?:' . $whitespace . preg_quote($marker, '~') . ')*)'
            . $whitespace . '</\1\s*>~i';
        do {
            $html = preg_replace($wrapped, '$2', $html, -1, $count) ?? $html;
        } while ($count > 0);
        return str_replace($marker, '', $html);
    }

    public function addOpenGraph(BeforeCompileHeadEvent $event): void
    {
        $app = $this->getApplication();
        if (!$app->isClient('site') || $app->getInput()->getCmd('format', 'html') !== 'html') {
            return;
        }
        $document = $event->getDocument();
        if ($document->getType() !== 'html') {
            return;
        }

        $input = $app->getInput();
        $siteName = $this->clean((string) $app->get('sitename', ''));
        $siteDescription = $this->clean((string) $app->get('MetaDesc', ''));
        $option = $input->getCmd('option', '');
        $view = $input->getCmd('view', '');
        $menu = $app->getMenu()->getActive();
        $home = $menu && (bool) $menu->home;
        $isArticle = $option === 'com_content' && $view === 'article';

        $title = $this->clean((string) $document->getTitle(), $siteName);
        $description = $this->clean((string) $document->getDescription(), $siteDescription);
        $type = 'website';
        $fallbackImage = ImageTags::trimPath((string) $this->params->get('fallback_image', self::FALLBACK_IMAGE));
        $image = $this->absoluteUrl($fallbackImage);
        $alt = $siteName;
        $article = null;
        $explicitText = false;

        if ($isArticle) {
            $id = $input->getInt('id', 0);
            if ($id > 0) {
                $article = $this->loadArticle($id);
            }
            if ($article === null) {
                // Do not create social metadata from a denied/unavailable
                // article's document title or fallback description.
                return;
            }
            if ($article !== null) {
                $type = 'article';
                $title = $this->clean((string) $article->title, $title);
                $intro = (string) $article->introtext;
                $full = (string) $article->fulltext;
                $textOverride = $this->overrideBlock($intro, $full, 'opengraph_text');
                $explicitText = $textOverride !== null;
                $picOverride = $this->overrideBlock($intro, $full, 'opengraph_pic');
                $images = json_decode((string) $article->images, true);
                $images = is_array($images) ? $images : [];

                // Source options default to enabled, preserving the previous behavior.
                $useJoomlaImages = (bool) $this->params->get('detect_joomla_image', 1);
                $useTextImages = (bool) $this->params->get('detect_text_image', 1);
                $usePopup = $useTextImages && (bool) $this->params->get('detect_image_popup', 1);
                $useGallery = $useTextImages && (bool) $this->params->get('detect_image_gallery', 1);
                $useModal = $useTextImages && (bool) $this->params->get('detect_modal', 1);
                $useJce = $useTextImages && (bool) $this->params->get('detect_jcepopup', 1);
                $useImg = $useTextImages && (bool) $this->params->get('detect_img', 1);

                $configuredImage = '';
                $configuredAlt = '';
                if ($useJoomlaImages) {
                    // Full article view: prefer the complete article image; the
                    // intro image is only the fallback when no full image is set.
                    // The selected alt always belongs to the selected image.
                    $configuredImage = ImageTags::trimPath((string) ($images['image_fulltext'] ?? ''));
                    $configuredAlt = (string) ($images['image_fulltext_alt'] ?? '');
                    if ($configuredImage === '') {
                        $configuredImage = ImageTags::trimPath((string) ($images['image_intro'] ?? ''));
                        $configuredAlt = (string) ($images['image_intro_alt'] ?? '');
                    }
                }
                $chosen = null;
                if ($picOverride !== null) {
                    // Explicit override has highest priority, even if image switches are disabled.
                    $chosen = ['url' => $this->overrideImageUrl($picOverride), 'alt' => $title];
                    $image = ''; // An empty/invalid override must not retain the fallback image.
                } elseif ($configuredImage !== '') {
                    $chosen = ['url' => $configuredImage, 'alt' => $this->clean($configuredAlt)];
                } elseif ($usePopup || $useGallery || $useModal || $useJce || $useImg) {
                    // A shortcode in a comment or hidden override is never an
                    // automatically selected image candidate.
                    $showIntro = $this->isIntroVisible($article);
                    // Search only the second field if the preferred field has
                    // no eligible image (avoids unnecessary gallery file scans).
                    $fields = $showIntro ? [$intro, $full] : [$full, $intro];
                    foreach ($fields as $fieldHtml) {
                        $chosen = $this->firstImage(
                            $this->imageSearchHtml($fieldHtml), $useModal, $useJce, $useImg, $usePopup, $useGallery
                        );
                        if ($chosen !== null) {
                            break;
                        }
                    }
                }
                if ($chosen !== null) {
                    $candidate = $this->absoluteUrl($chosen['url'], $picOverride === null);
                    if ($candidate !== '') {
                        $image = $candidate;
                        $alt = $this->clean($chosen['alt'], $title);
                    }
                }

                // Description selection is independent of image location and show_intro.
                // Prefer stored introtext, falling back to fulltext only if intro has no text.
                $introDescription = $this->clean($intro);
                $fullDescription = $this->clean($full);
                $description = $textOverride !== null
                    ? $this->clean($textOverride)
                    : ($introDescription !== ''
                        ? $introDescription
                        : ($fullDescription !== ''
                            ? $fullDescription
                            : $this->clean((string) $article->metadesc, $description)));
            }
        }

        // Homepage, featured, category blog/list and archive list always use fallback image.
        // Also applies to other non-article views.
        $url = $this->currentUrl();
        if ($home && !$isArticle) {
            $title = $this->clean($title, $siteName);
        }
        // Guarantee a meaningful description even when no page/global meta description exists.
        if ($description === '' && !$explicitText) {
            $description = $siteName !== '' && !str_contains($title, $siteName)
                ? $title . ' – ' . $siteName
                : $title;
        }
        $ogDescription = $this->shorten($description, $this->descriptionLimit('og_description_limit'));
        $twitterDescription = $this->shorten($description, $this->descriptionLimit('twitter_description_limit'));
        $locale = str_replace('-', '_', $app->getLanguage()->getTag());

        $meta = [
            'og:locale' => $locale,
            'og:type' => $type,
            'og:title' => $title,
            'og:description' => $ogDescription,
            'og:site_name' => $siteName,
            'og:url' => $url,
            'og:image' => $image,
            'og:image:alt' => $image !== '' ? $this->clean($alt, $siteName) : '',
        ];
        if (str_starts_with($image, 'https://')) {
            $meta['og:image:secure_url'] = $image;
        }
        $facebookPageId = trim((string) $this->params->get('facebook_page_id', ''));
        if ($facebookPageId !== '' && ctype_digit($facebookPageId)) {
            $meta['fb:pages'] = $facebookPageId;
        }
        if (self::FACEBOOK_APP_ID !== '') {
            $meta['fb:app_id'] = self::FACEBOOK_APP_ID;
        }
        if ($article !== null) {
            if (!empty($article->publish_up) && $article->publish_up !== '0000-00-00 00:00:00') {
                $meta['article:published_time'] = $this->dateIso((string) $article->publish_up);
            } elseif (!empty($article->created)) {
                $meta['article:published_time'] = $this->dateIso((string) $article->created);
            }
            if (!empty($article->modified) && $article->modified !== '0000-00-00 00:00:00') {
                $meta['article:modified_time'] = $this->dateIso((string) $article->modified);
            }
            if (!empty($article->category_title)) {
                $meta['article:section'] = $this->clean((string) $article->category_title);
            }
        }
        foreach ($meta as $name => $content) {
            $this->tag($document, 'property', $name, (string) $content);
        }
        foreach ([
            'twitter:card' => $image !== '' ? 'summary_large_image' : 'summary',
            'twitter:title' => $title,
            'twitter:description' => $twitterDescription,
            'twitter:image' => $image,
            'twitter:image:alt' => $image !== '' ? $this->clean($alt, $siteName) : '',
        ] as $name => $content) {
            $this->tag($document, 'name', $name, $content);
        }
    }

    /**
     * Fetch only articles visible to the current Joomla identity and language.
     * Article, category and ancestor access/status plus publication dates are
     * checked, even if another extension invokes article views unusually.
     */
    private function loadArticle(int $id): ?object
    {
        $app = $this->getApplication();
        $levels = array_values(array_unique(array_map('intval', $app->getIdentity()->getAuthorisedViewLevels())));
        if (!$levels) {
            return null;
        }
        $allowed = implode(',', $levels);
        $db = $this->getDatabase();
        $now = $db->quote(gmdate($db->getDateFormat()));
        $nullDate = $db->quote($db->getNullDate());
        $query = $db->createQuery()
            ->select('a.title, a.introtext, a.fulltext, a.images, a.attribs, a.metadesc, a.created, a.modified, a.publish_up, c.title AS category_title')
            ->from($db->quoteName('#__content', 'a'))
            ->innerJoin($db->quoteName('#__categories', 'c') . ' ON c.id = a.catid')
            ->where('a.id = ' . (int) $id)
            ->where('a.state IN (1, 2)')
            ->where('a.access IN (' . $allowed . ')')
            ->where('c.access IN (' . $allowed . ')')
            ->where('c.published = 1')
            ->where('c.extension = ' . $db->quote('com_content'))
            ->where('(a.publish_up IS NULL OR a.publish_up = ' . $nullDate . ' OR a.publish_up <= ' . $now . ')')
            ->where('(a.publish_down IS NULL OR a.publish_down = ' . $nullDate . ' OR a.publish_down >= ' . $now . ')')
            ->where('NOT EXISTS (SELECT 1 FROM ' . $db->quoteName('#__categories', 'ancestor')
                . ' WHERE ancestor.lft < c.lft AND ancestor.rgt > c.rgt AND ancestor.id > 1'
                . ' AND (ancestor.published <> 1 OR ancestor.access NOT IN (' . $allowed . ')))');
        if ($app->getLanguageFilter()) {
            $query->where('a.language IN (' . $db->quote('*') . ', ' . $db->quote($app->getLanguage()->getTag()) . ')');
            $query->where('c.language IN (' . $db->quote('*') . ', ' . $db->quote($app->getLanguage()->getTag()) . ')');
        }
        $db->setQuery($query);
        return $db->loadObject() ?: null;
    }

    /** Omit comments and our metadata-only blocks from automatic image search. */
    private function imageSearchHtml(string $html): string
    {
        $html = preg_replace('~<!--.*?-->~s', ' ', $html) ?? $html;
        $html = preg_replace('~<(?:script|style|template)\b[^>]*>[\s\S]*?</(?:script|style|template)\s*>~i', ' ', $html) ?? $html;
        return $this->removeOverrideBlocks($html);
    }

    /** Resolve the effective Joomla show_intro preference: menu, article, component. */
    private function isIntroVisible(object $article): bool
    {
        $app = $this->getApplication();
        $menu = $app->getMenu()->getActive();
        $menuValue = $menu ? $menu->getParams()->get('show_intro') : null;
        if ($menuValue === 0 || $menuValue === 1 || $menuValue === '0' || $menuValue === '1') {
            return (bool) $menuValue;
        }

        $params = json_decode((string) ($article->attribs ?? '{}'), true);
        $articleValue = is_array($params) ? ($params['show_intro'] ?? null) : null;
        if ($articleValue === 0 || $articleValue === 1 || $articleValue === '0' || $articleValue === '1') {
            return (bool) $articleValue;
        }

        return (bool) $app->getParams('com_content')->get('show_intro', 1);
    }

    /** Find the first eligible image in stored article-text order (old and new tags). */
    private function firstImage(
        string $html,
        bool $useModal,
        bool $useJce,
        bool $useImg,
        bool $usePopup = false,
        bool $useGallery = false
    ): ?array {
        $candidates = ImageTags::candidates(
            $html, $usePopup, $useGallery, JPATH_ROOT, Uri::root(true), $useModal
        );

        // Legacy single images may also use an unpaired opening tag.
        if ($useModal && preg_match_all('~\{modal\b([^}]*)\}~i', $html, $modals, PREG_OFFSET_CAPTURE)) {
            foreach ($modals[1] as $i => $attributes) {
                $image = ImageTags::modalImage($attributes[0]);
                if ($image !== null) {
                    $candidates[] = [
                        'offset' => $modals[0][$i][1],
                        'url' => $image,
                        'alt' => '',
                    ];
                }
            }
        }

        // Keep document order even when {modal} and <img> are mixed in one field.
        if (($useJce || $useImg) && preg_match_all('~<img\b[^>]*>~is', $html, $imageMatches, PREG_OFFSET_CAPTURE)) {
            $dom = new DOMDocument('1.0', 'UTF-8');
            $old = libxml_use_internal_errors(true);
            try {
                $loaded = $dom->loadHTML(
                    '<?xml encoding="UTF-8"><div>' . ImageTags::htmlForImages($html) . '</div>',
                    LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING
                );
                if ($loaded) {
                    $imgs = $dom->getElementsByTagName('img');
                    $count = min($imgs->length, count($imageMatches[0]));
                    for ($i = 0; $i < $count; $i++) {
                        $img = $imgs->item($i);
                        $src = ImageTags::trimPath($img->getAttribute('src'));
                        if ($src === '') {
                            continue;
                        }
                        $popupHref = null;
                        $linkedImageHref = null;
                        $isJcePopup = false;
                        // Identify an actual jcepopup ancestor independently from ordinary img tags.
                        for ($node = $img->parentNode; $node !== null; $node = $node->parentNode) {
                            if ($node->nodeName !== 'a' || !$node->attributes?->getNamedItem('href')) {
                                continue;
                            }
                            $href = ImageTags::trimPath($node->attributes->getNamedItem('href')->nodeValue);
                            if (preg_match('~\.(?:jpe?g|png|webp|gif|avif)(?:[?#]|$)~i', $href)) {
                                $linkedImageHref = $href;
                                $class = ' ' . preg_replace('/\s+/u', ' ', trim($node->attributes->getNamedItem('class')?->nodeValue ?? '')) . ' ';
                                if (stripos($class, ' jcepopup ') !== false) {
                                    $isJcePopup = true;
                                    $popupHref = $href;
                                }
                            }
                            break;
                        }
                        if ($popupHref !== null && $useJce) {
                            $url = $popupHref;
                        } elseif ($useImg) {
                            // Disabled jcepopup recognition must not silently reuse its href.
                            $url = $isJcePopup ? $src : ($linkedImageHref ?? $src);
                        } else {
                            continue;
                        }
                        $candidates[] = [
                            'offset' => $imageMatches[0][$i][1],
                            'url' => $url,
                            'alt' => $this->clean($img->getAttribute('alt')),
                        ];
                    }
                }
            } finally {
                libxml_clear_errors();
                libxml_use_internal_errors($old);
            }
        }

        usort($candidates, static fn (array $a, array $b): int => $a['offset'] <=> $b['offset']);
        foreach ($candidates as $candidate) {
            if (isset($candidate['galleryPath'])) {
                $candidate['url'] = ImageTags::galleryImage(
                    $candidate['galleryPath'], JPATH_ROOT, Uri::root(true)
                ) ?? '';
            }
            if ($this->absoluteUrl($candidate['url']) !== '') {
                return ['url' => $candidate['url'], 'alt' => $candidate['alt']];
            }
        }
        return null;
    }

    /**
     * Validate a local picture override before resolving it against the Joomla URL.
     * Leading ../ segments may move up to (but never above) the website's URL
     * root. This permits images in a sibling directory, e.g. /joomla/../photos/.
     * Encoded dot segments, intermediate traversal and external URLs are denied.
     * This is URL normalization, not filesystem access or MIME verification.
     */
    private function overrideImageUrl(string $value): string
    {
        $value = ImageTags::trimPath(html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if ($value === '' || preg_match('~[\x00-\x1f\x7f]~', $value)
            || str_contains($value, '\\') || str_starts_with($value, '/')
            || str_contains($value, ':')) {
            return '';
        }
        $parts = parse_url($value);
        if ($parts === false || isset($parts['scheme']) || isset($parts['host'])
            || isset($parts['user']) || isset($parts['pass']) || empty($parts['path'])
            || isset($parts['fragment'])
            || preg_match('~%(?![0-9a-f]{2})~i', $value)
            || (isset($parts['query']) && preg_match('~[\x00-\x1f\x7f]~', rawurldecode($parts['query'])))) {
            return '';
        }

        // The Joomla installation can itself be nested (e.g. /sites/joomla/).
        // Only allow enough leading "../" hops to reach the domain root.
        $rootPath = (string) (parse_url(Uri::root(), PHP_URL_PATH) ?: '/');
        $rootDepth = count(array_filter(explode('/', trim($rootPath, '/')), 'strlen'));
        $usedParents = 0;
        $regularSegmentSeen = false;
        foreach (explode('/', $parts['path']) as $segment) {
            $decoded = rawurldecode($segment);
            if ($decoded === '..' && $segment === '..' && !$regularSegmentSeen) {
                if (++$usedParents > $rootDepth) {
                    return '';
                }
                continue;
            }
            // No intermediate traversal or encoded dot segments; reject encoded
            // path separators and control characters to avoid ambiguous URLs.
            if ($decoded === '' || $decoded === '.' || $decoded === '..'
                || str_contains($decoded, '/') || str_contains($decoded, '\\')
                || preg_match('~[\x00-\x1f\x7f]~', $decoded)) {
                return '';
            }
            $regularSegmentSeen = true;
        }
        if (!preg_match('~\.(?:jpe?g|png|gif|webp|avif)$~i', $parts['path'])) {
            return '';
        }
        return $value;
    }

    /** Optional trusted canonical origin, otherwise Joomla's configured root. */
    private function siteOrigin(): string
    {
        $configured = trim((string) $this->params->get('canonical_origin', ''));
        if ($configured !== '') {
            $parts = parse_url($configured);
            if (is_array($parts) && in_array(strtolower($parts['scheme'] ?? ''), ['https', 'http'], true)
                && !empty($parts['host']) && !isset($parts['user']) && !isset($parts['pass'])
                && !isset($parts['query']) && !isset($parts['fragment'])
                && (!isset($parts['path']) || $parts['path'] === '/')) {
                return strtolower($parts['scheme']) . '://' . $parts['host']
                    . (isset($parts['port']) ? ':' . $parts['port'] : '');
            }
        }
        $root = parse_url(Uri::root());
        if (!is_array($root) || empty($root['host']) || empty($root['scheme'])) {
            return '';
        }
        return strtolower($root['scheme']) . '://' . $root['host']
            . (isset($root['port']) ? ':' . $root['port'] : '');
    }

    private function absoluteUrl(string $url, bool $decodeEntities = true): string
    {
        // Explicit overrides have already been decoded and validated as local paths.
        if ($decodeEntities) {
            $url = html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }
        $url = preg_replace('~#joomlaImage://.*$~i', '', $url) ?? $url;
        $url = ImageTags::trimPath($url);
        if ($url === '' || preg_match('~[\x00-\x1f\x7f]~', $url)) {
            return '';
        }
        $url = ImageTags::encodeSpaces($url);
        if (str_starts_with($url, '//')) {
            $root = parse_url(Uri::root());
            $url = ($root['scheme'] ?? 'https') . ':' . $url;
        }
        $parts = parse_url($url);
        if ($parts === false || isset($parts['user']) || isset($parts['pass'])) {
            return '';
        }
        if (isset($parts['scheme'])) {
            return in_array(strtolower($parts['scheme']), ['https', 'http'], true)
                && !empty($parts['host']) ? $url : '';
        }
        if (isset($parts['host']) || str_starts_with($url, '\\')) {
            return '';
        }
        $origin = $this->siteOrigin();
        if ($origin === '') {
            return '';
        }
        $rootPath = parse_url(Uri::root(), PHP_URL_PATH) ?: '/';
        $path = str_starts_with($url, '/') ? $url : rtrim($rootPath, '/') . '/' . $url;
        $parts = parse_url($path);
        if ($parts === false) {
            return '';
        }
        $segments = [];
        foreach (explode('/', $parts['path'] ?? '') as $segment) {
            if ($segment === '' || $segment === '.') {
                continue;
            }
            if ($segment === '..') {
                array_pop($segments);
            } else {
                $segments[] = $segment;
            }
        }
        $normalized = '/' . implode('/', $segments);
        if (isset($parts['query'])) {
            $normalized .= '?' . $parts['query'];
        }
        if (isset($parts['fragment'])) {
            $normalized .= '#' . $parts['fragment'];
        }
        return $origin . $normalized;
    }

    private function currentUrl(): string
    {
        $parts = parse_url(Uri::getInstance()->toString(['scheme', 'host', 'port', 'path', 'query']));
        $origin = $this->siteOrigin();
        if (!is_array($parts) || $origin === '') {
            return '';
        }
        return $origin . ($parts['path'] ?? '/')
            . (isset($parts['query']) ? '?' . $parts['query'] : '');
    }

    /**
     * Track nesting by name so standalone tags cannot interrupt another
     * block. Extend each outer range through its last matching closer.
     * Merge overlapping ranges in source order without rescanning the text.
     */
    private function removePairedShortcodes(string $text): string
    {
        $pattern = '~\{(?:([a-z][a-z0-9_.:-]*)(?:' . ImageTags::TAG_SPACE . '[^{}]*)?|/([a-z][a-z0-9_.:-]*))\}~i';
        $offset = 0;
        $pending = [];
        $ranges = [];
        while (preg_match($pattern, $text, $match, PREG_OFFSET_CAPTURE, $offset)) {
            [$token, $start] = $match[0];
            $offset = $start + strlen($token);
            if (!isset($match[2])) {
                $name = strtolower($match[1][0]);
                if (!isset($pending[$name])) {
                    $pending[$name] = ['start' => $start, 'depth' => 0];
                    $ranges[$start] = null;
                }
                ++$pending[$name]['depth'];
                continue;
            }

            $name = strtolower($match[2][0]);
            if (isset($pending[$name])) {
                $ranges[$pending[$name]['start']] = $offset;
                if (--$pending[$name]['depth'] === 0) {
                    unset($pending[$name]);
                }
            }
        }

        // An unclosed access-control block may protect the rest of the text.
        foreach (['onlymembers', 'members', 'private', 'restricted', 'restrict', 'access', 'membership'] as $name) {
            if (isset($pending[$name])) {
                $ranges[$pending[$name]['start']] = strlen($text);
            }
        }

        $result = '';
        $cursor = 0;
        foreach ($ranges as $start => $end) {
            if ($end === null) {
                continue;
            }
            if ($start >= $cursor) {
                $result .= substr($text, $cursor, $start - $cursor) . ' ';
            }
            $cursor = max($cursor, $end);
        }

        return $cursor === 0 ? $text : $result . substr($text, $cursor);
    }

    /**
     * By default redact *paired* foreign plugin shortcodes including their
     * content. Unknown plugins may contain access-controlled text. Sites that
     * know their shortcodes only format public text can opt into legacy mode.
     */
    private function filterForeignShortcodes(string $text): string
    {
        $preserve = (bool) $this->params->get('preserve_shortcode_text', 0);
        if (!$preserve) {
            $text = $this->removePairedShortcodes($text);
        }
        return preg_replace('~\{/?[a-z][a-z0-9_.:-]*(?:' . ImageTags::TAG_SPACE . '[^{}]*)?\}~i', ' ', $text) ?? $text;
    }

    private function clean(string $text, string $fallback = ''): string
    {
        $text = preg_replace('~<script\b[^>]*>.*?</script>~is', ' ', $text) ?? $text;
        $text = preg_replace('~<style\b[^>]*>.*?</style>~is', ' ', $text) ?? $text;
        $text = preg_replace('~<!--.*?-->~s', ' ', $text) ?? $text;
        $text = $this->removeOverrideBlocks($text);
        // Paired foreign plugin content is private by default; see option.
        $text = $this->filterForeignShortcodes($text);
        // Preserve word boundaries across HTML blocks and explicit line breaks.
        // Inline formatting (e.g. <strong>) should not introduce extra spaces.
        $text = preg_replace(
            '~</?(?:p|div|h[1-6]|li|ul|ol|table|tr|td|th|section|article|header|footer|blockquote|pre)\b[^>]*>|<br\b[^>]*\/?\s*>|<hr\b[^>]*\/?\s*>~i',
            ' ',
            $text
        ) ?? $text;
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
        return $text !== '' ? $text : $fallback;
    }

    /** Bound user-configured lengths to avoid unreasonable processing or output sizes. */
    private function descriptionLimit(string $parameter): int
    {
        $value = filter_var($this->params->get($parameter, self::DESCRIPTION_LIMIT), FILTER_VALIDATE_INT);
        return $value === false ? self::DESCRIPTION_LIMIT : max(1, min(2000, $value));
    }

    private function shorten(string $value, int $limit): string
    {
        return mb_strlen($value, 'UTF-8') > $limit
            ? mb_substr($value, 0, $limit, 'UTF-8') . '…'
            : $value;
    }

    private function dateIso(string $date): string
    {
        try {
            return (new \DateTimeImmutable($date, new \DateTimeZone('UTC')))->format(DATE_ATOM);
        } catch (\Exception) {
            return '';
        }
    }

    private function tag($document, string $attribute, string $name, string $content): void
    {
        if ($content === '') {
            return;
        }
        // Escape only here, once. Do not pre-escape metadata values.
        $document->addCustomTag(sprintf(
            '<meta %s="%s" content="%s">',
            $attribute,
            htmlspecialchars($name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
            htmlspecialchars($content, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
        ));
    }
}
