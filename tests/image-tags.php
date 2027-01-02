<?php
/**
 * Standalone regression tests for the saved article tag reader.
 * SPDX-License-Identifier: GPL-3.0-or-later
 */
use BlackBrix\Plugin\System\OpenGraph\Service\ImageTags;

if (PHP_SAPI !== 'cli') {
    exit(1);
}
define('_JEXEC', 1);
require dirname(__DIR__) . '/plugin/src/Service/ImageTags.php';

function readCandidates(string $body, bool $popup = true, bool $gallery = true): array
{
    return ImageTags::candidates($body, $popup, $gallery, __DIR__, '/cms');
}

function expectSame(mixed $actual, mixed $expected, string $label): void
{
    if ($actual !== $expected) {
        throw new RuntimeException($label . ' failed: ' . var_export($actual, true));
    }
}

$prefix = 'Café {other key="1"}';
$suffix = '{pdf-link file="example.pdf"}';
$offset = strlen($prefix);
$popup = ['offset' => $offset, 'url' => 'images/M%C3%A4rz.jpg', 'alt' => 'A & B'];
$gallery = ['offset' => $offset, 'url' => '', 'alt' => '', 'galleryPath' => 'images/event'];
$spaces = [
    'regular' => ' ', 'literal' => "\u{00A0}", 'named' => '&nbsp;',
    'decimal' => '&#160;', 'hex' => '&#xA0;', 'padded' => '&#X00a0;',
    'mixed' => " \u{00A0}\t", 'line break' => "\n",
];
foreach ($spaces as $name => $s) {
    $a = '{image-popup' . $s . 'image="images/März.jpg"' . $s . 'alt="A &amp; B"}';
    $b = '{image-gallery' . $s . 'path="images/event"' . $s . 'group="one"}';
    expectSame(readCandidates($prefix . $a . $suffix), [$popup], "$name popup");
    expectSame(readCandidates($prefix . $b . $suffix), [$gallery], "$name gallery");
    expectSame(readCandidates($a, false), [], "$name popup switch");
    expectSame(readCandidates($b, true, false), [], "$name gallery switch");
    expectSame(readCandidates("<code>$a</code><!--$b-->"), [], "$name protected contexts");
    $later = $popup;
    $later['offset'] += strlen($b);
    expectSame(readCandidates($prefix . $b . $a), [$gallery, $later], "$name source order");
}
foreach ([
    '{image-popupX image="images/a.jpg"}',
    '{image-popupimage="images/a.jpg"}',
    '{image-gallery&nbsp;path="images/event"}',
    "{image-popup\u{00A0}image='a.jpg' image='b.jpg'}",
    "{image-popup\u{00A0}image='a.jpg' unknown='x'}",
    '{image-popup&#160;image="images/_resized/file.jpg"}',
    '{image-popup&#160;image="images/../file.jpg"}',
    '{image-gallery&#xA0;path="images/event" group="x" output="invalid"}',
] as $invalid) {
    expectSame(readCandidates($invalid), [], $invalid);
}

// Check the same path handling used by article fields, overrides and fallbacks.
foreach ($spaces + ['narrow' => "\u{202F}", 'narrow encoded' => '&#8239;'] as $name => $s) {
    $file = "images/A  B\u{00A0}C.jpg";
    $padded = $s . $file . $s;
    expectSame(ImageTags::trimPath($padded), $file, "$name padding");
    expectSame(ImageTags::trimPath($s), '', "$name blank path");
    $image = $s . 'image' . $s . '=' . $s . '"' . $padded . '"';
    expectSame(ImageTags::modalImage($image), $file, "$name modal");
    expectSame(ImageTags::modalImage(' group="x"' . $image), $file, "$name modal after group");
    $old = '{modal' . $s . 'gallery="' . $s . 'images/event' . $s . '"}{/modal}';
    $items = ImageTags::candidates($old, false, false, __DIR__, '/cms', true);
    expectSame($items[0]['galleryPath'] ?? null, 'images/event', "$name modal gallery");
    $items = readCandidates('{image-popup' . $image . '}');
    expectSame($items[0]['url'] ?? null, 'images/A%20%20B%C2%A0C.jpg', "$name popup path");

    // Verify that the DOM receives the repaired attributes, with quoted
    // values, literal spacing and offsets in the original article intact.
    $html = '<a' . $s . 'class="jcepopup"' . $s . 'href="' . $file . '">'
        . '<img' . $s . 'src' . $s . '=' . $s . '"images/small.jpg" alt="A&nbsp;B"></a>';
    $copy = ImageTags::htmlForImages($html);
    expectSame(strlen($copy), strlen($html), "$name byte count");
    $dom = new DOMDocument();
    $dom->loadHTML('<?xml encoding="UTF-8">' . $copy, LIBXML_NONET);
    $link = $dom->getElementsByTagName('a')->item(0);
    $img = $dom->getElementsByTagName('img')->item(0);
    expectSame($link?->getAttribute('class'), 'jcepopup', "$name JCE class");
    expectSame($link?->getAttribute('href'), $file, "$name JCE target");
    expectSame($img?->getAttribute('src'), 'images/small.jpg', "$name img source");
    expectSame($img?->getAttribute('alt'), "A\u{00A0}B", "$name quoted alt");
}
expectSame(ImageTags::modalImage(' title=\'foo image="bad.jpg"\''), null, 'ignore quoted text');
expectSame(ImageTags::encodeSpaces("A B\u{00A0}C%20D.jpg"), 'A%20B%C2%A0C%20D.jpg', 'URL encoding');
expectSame(ImageTags::trimPath('%20a.jpg%20'), '%20a.jpg%20', 'explicit escapes');
$unchanged = '<p title="A&nbsp;B">A&nbsp;B</p><img src="a&nbsp;b.jpg">';
expectSame(ImageTags::htmlForImages($unchanged), $unchanged, 'protect content and quoted paths');
echo "Image tag regression tests passed.\n";
