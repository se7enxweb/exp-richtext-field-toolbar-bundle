<?php
/**
 * This file is part of the se7enxweb/exp-richtext-field-toolbar-bundle package.
 *
 * @copyright Copyright (C) 7x (se7enx.com). All rights reserved.
 * @license GNU General Public License v2.0 (or any later version); SPDX-License-Identifier: GPL-2.0-or-later
 *
 * Plain PHP tests for the parts that need no repository: the format catalog, the profile resolver and the
 * DocBook sanitizer. Run: php tests/run.php   (exit code 0 = all passed)
 */

spl_autoload_register(function ($class) {
    $prefix = 'Se7enxweb\\ExpRichTextFieldToolbarBundle\\';
    if (strpos($class, $prefix) !== 0) {
        return;
    }
    $file = __DIR__ . '/../src/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

use Se7enxweb\ExpRichTextFieldToolbarBundle\Config\FieldProfileResolver;
use Se7enxweb\ExpRichTextFieldToolbarBundle\Config\FormatCatalog;
use Se7enxweb\ExpRichTextFieldToolbarBundle\Sanitizer\DocBookFormatSanitizer;

$failures = 0;
$count = 0;

function check($label, $condition)
{
    global $failures, $count;
    $count++;
    if ($condition) {
        echo "PASS  $label\n";
    } else {
        $failures++;
        echo "FAIL  $label\n";
    }
}

function doc($body)
{
    $xml = '<?xml version="1.0" encoding="UTF-8"?>'
        . '<section xmlns="http://docbook.org/ns/docbook" xmlns:xlink="http://www.w3.org/1999/xlink"'
        . ' xmlns:ezxhtml="http://ibexa.co/xmlns/dxp/docbook/xhtml" xmlns:ezcustom="http://ibexa.co/xmlns/dxp/docbook/custom"'
        . ' version="5.0-variant ezpublish-1.0">' . $body . '</section>';
    $document = new DOMDocument();
    $document->loadXML($xml);

    return $document;
}

function body(DOMDocument $document)
{
    $out = '';
    foreach ($document->documentElement->childNodes as $child) {
        $out .= $document->saveXML($child);
    }

    return $out;
}

// Catalog
$buttons = FormatCatalog::allowedButtons(array('bold', 'italic', 'link'));
check('allowed buttons contain bold, italic, ibexaLink', in_array('bold', $buttons, true) && in_array('italic', $buttons, true) && in_array('ibexaLink', $buttons, true));
check('allowed buttons keep the separator and move buttons', in_array('|', $buttons, true) && in_array('ibexaMoveUp', $buttons, true));
check('allowed buttons drop heading and insertTable', !in_array('heading', $buttons, true) && !in_array('insertTable', $buttons, true));
$blocked = FormatCatalog::blockedModel(array('bold', 'italic', 'link'));
check('blocked model has heading1 and table', in_array('heading1', $blocked['elements'], true) && in_array('table', $blocked['elements'], true));
check('blocked model keeps bold and link attributes allowed', !in_array('bold', $blocked['attributes'], true) && !in_array('ibexaLinkHref', $blocked['attributes'], true));

// Resolver
$resolver = new FieldProfileResolver(
    array('inline' => array('formats' => array('bold', 'italic', 'link')), 'full' => array('formats' => FormatCatalog::names())),
    array('article/summary' => 'inline', '*/summary' => 'full', '*/teaser' => 'inline'),
    'strip'
);
check('exact content type wins over *', $resolver->resolveProfileName('article', 'summary') === 'inline');
check('* matches other content types', $resolver->resolveProfileName('blog_post', 'summary') === 'full');
check('unmapped field is not limited', $resolver->resolve('article', 'body') === null);
$browser = $resolver->browserConfigFor('article', array('summary', 'body'));
check('browser config lists only limited fields', array_keys($browser) === array('summary'));
check('browser config carries buttons and blocked model', isset($browser['summary']['buttons'], $browser['summary']['blocked']['elements']));

// Sanitizer
$sanitizer = new DocBookFormatSanitizer();
$inline = array('bold', 'italic', 'link');

$document = doc('<title ezxhtml:level="2">Big heading</title><para><emphasis role="strong">b</emphasis> <emphasis>i</emphasis> <emphasis role="underlined">u</emphasis> <link xlink:href="ezurl://1">l</link></para>');
$violations = $sanitizer->findViolations($document, $inline);
check('findViolations reports heading and underline', isset($violations['heading'], $violations['underline']) && count($violations) === 2);
check('findViolations leaves the document unchanged', strpos(body($document), '<title') !== false);
$report = $sanitizer->sanitize($document, $inline);
$out = body($document);
check('heading became a paragraph with its text', strpos($out, '<para>Big heading</para>') === 0);
check('underline unwrapped, text kept', strpos($out, 'underlined') === false && strpos($out, ' u ') !== false);
check('bold, italic and link kept', strpos($out, 'role="strong"') !== false && strpos($out, '<emphasis>i</emphasis>') !== false && strpos($out, '<link') !== false);
check('report counts removed formats', $report === array('underline' => 1, 'heading' => 1));

$document = doc('<itemizedlist><listitem><para>one</para></listitem><listitem><para>two <emphasis role="strong">x</emphasis></para></listitem></itemizedlist>');
$sanitizer->sanitize($document, $inline);
check('list flattened into its paragraphs', body($document) === '<para>one</para><para>two <emphasis role="strong">x</emphasis></para>');

$document = doc('<informaltable><tbody><tr><td>cell a</td><td><para>cell b</para></td></tr></tbody></informaltable>');
$sanitizer->sanitize($document, $inline);
check('table flattened, bare cell text kept in a paragraph', body($document) === '<para>cell a</para><para>cell b</para>');

$document = doc('<ezembed xlink:href="ezcontent://57" view="embed"/><para>text<ezembedinline xlink:href="ezcontent://58" view="embed-inline"/></para>');
$sanitizer->sanitize($document, $inline);
check('embeds removed', body($document) === '<para>text</para>');

$document = doc('<eztemplate name="ezyoutube"><ezconfig><ezvalue key="video_url">x</ezvalue></ezconfig></eztemplate><para ezxhtml:textalign="center">c</para>');
$sanitizer->sanitize($document, $inline);
check('custom tag removed and alignment dropped', body($document) === '<para>c</para>');

$document = doc('<programlisting><![CDATA[a < b]]></programlisting><blockquote><para>q</para></blockquote>');
$sanitizer->sanitize($document, $inline);
check('formatted block becomes a paragraph, quote flattened', body($document) === '<para>a &lt; b</para><para>q</para>');

$document = doc('<itemizedlist><listitem><para>a</para><itemizedlist><listitem><para>b</para></listitem></itemizedlist></listitem></itemizedlist>');
$sanitizer->sanitize($document, $inline);
check('nested lists flattened in order', body($document) === '<para>a</para><para>b</para>');

$document = doc('<title ezxhtml:level="2">H</title><para>p</para>');
check('allowed formats are left alone', $sanitizer->sanitize($document, FormatCatalog::names()) === array());

echo "\n" . ($count - $failures) . "/$count passed\n";
exit($failures === 0 ? 0 : 1);
