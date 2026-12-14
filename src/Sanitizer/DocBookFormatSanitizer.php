<?php
/**
 * This file is part of the se7enxweb/exp-richtext-field-toolbar-bundle package.
 *
 * @copyright Copyright (C) 7x (se7enx.com). All rights reserved.
 * @license GNU General Public License v2.0 (or any later version); SPDX-License-Identifier: GPL-2.0-or-later
 */

namespace Se7enxweb\ExpRichTextFieldToolbarBundle\Sanitizer;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use Se7enxweb\ExpRichTextFieldToolbarBundle\Config\FormatCatalog;

/**
 * Removes every format a field may not hold from stored RichText (DocBook) XML.
 *
 * Text is never lost: inline formats are unwrapped, headings and code blocks become paragraphs, lists, tables and
 * quotes are flattened into their paragraphs. Only embeds, custom tags and empty anchors are dropped, because they
 * have no text of their own.
 */
class DocBookFormatSanitizer
{
    const NS_DOCBOOK = 'http://docbook.org/ns/docbook';
    const NS_EZXHTML = 'http://ibexa.co/xmlns/dxp/docbook/xhtml';
    const NS_XML = 'http://www.w3.org/XML/1998/namespace';

    /**
     * Counts what would be removed, without changing $document.
     *
     * @param string[] $allowedFormats
     *
     * @return array<string, int> format name => number of occurrences that are not allowed
     */
    public function findViolations(DOMDocument $document, array $allowedFormats)
    {
        $copy = new DOMDocument();
        $copy->loadXML($document->saveXML());

        return $this->sanitize($copy, $allowedFormats);
    }

    /**
     * Strips every format that is not in $allowedFormats from $document, in place.
     *
     * @param string[] $allowedFormats
     *
     * @return array<string, int> format name => number of occurrences removed (formats with none are left out)
     */
    public function sanitize(DOMDocument $document, array $allowedFormats)
    {
        $xpath = new DOMXPath($document);
        $xpath->registerNamespace('d', self::NS_DOCBOOK);
        $xpath->registerNamespace('ezxhtml', self::NS_EZXHTML);

        $report = array();
        foreach (FormatCatalog::all() as $format => $definition) {
            if (in_array($format, $allowedFormats, true)) {
                continue;
            }
            foreach ($definition['docbook'] as $rule) {
                $nodes = $xpath->query($rule['xpath']);
                if ($nodes === false) {
                    continue;
                }
                // Copy first: the list is live in document order and the actions below move nodes around.
                $matches = array();
                foreach ($nodes as $node) {
                    $matches[] = $node;
                }
                foreach ($matches as $node) {
                    if (!$node instanceof DOMElement || !$this->isAttached($node, $document)) {
                        continue;
                    }
                    $this->apply($rule['action'], $node, $document);
                    $report[$format] = (isset($report[$format]) ? $report[$format] : 0) + 1;
                }
            }
        }

        return $report;
    }

    private function apply($action, DOMElement $node, DOMDocument $document)
    {
        switch ($action) {
            case 'unwrap':
                $this->unwrap($node);
                break;
            case 'remove':
                $node->parentNode->removeChild($node);
                break;
            case 'to_para':
                $this->replaceWithPara($node, $document);
                break;
            case 'flatten':
                $this->flatten($node, $document);
                break;
            case 'unwrap_content':
                $this->unwrapCustomStyle($node, $document);
                break;
            case 'drop_xml_id':
                $node->removeAttributeNS(self::NS_XML, 'id');
                break;
            case 'drop_textalign':
                $node->removeAttributeNS(self::NS_EZXHTML, 'textalign');
                break;
        }
    }

    private function isAttached(DOMNode $node, DOMDocument $document)
    {
        while ($node !== null) {
            if ($node === $document) {
                return true;
            }
            $node = $node->parentNode;
        }

        return false;
    }

    private function unwrap(DOMElement $node)
    {
        $parent = $node->parentNode;
        while ($node->firstChild !== null) {
            $parent->insertBefore($node->firstChild, $node);
        }
        $parent->removeChild($node);
    }

    /**
     * A heading or a code block becomes one paragraph with the same inline content.
     */
    private function replaceWithPara(DOMElement $node, DOMDocument $document)
    {
        $para = $document->createElementNS(self::NS_DOCBOOK, 'para');
        if ($node->localName === 'programlisting' || $node->localName === 'literallayout') {
            $para->appendChild($document->createTextNode($node->textContent));
        } else {
            while ($node->firstChild !== null) {
                $para->appendChild($node->firstChild);
            }
        }
        $node->parentNode->replaceChild($para, $node);
    }

    /**
     * A list, table or quote is replaced by the paragraphs it contains, in order. Cells or items that hold bare
     * text get a paragraph of their own so no text is lost.
     */
    private function flatten(DOMElement $node, DOMDocument $document)
    {
        $parent = $node->parentNode;
        $blocks = array();
        $this->collectBlocks($node, $document, $blocks);
        foreach ($blocks as $block) {
            $parent->insertBefore($block, $node);
        }
        $parent->removeChild($node);
    }

    /**
     * @param DOMElement[] $blocks
     */
    private function collectBlocks(DOMElement $container, DOMDocument $document, array &$blocks)
    {
        $loose = null;
        $children = array();
        foreach ($container->childNodes as $child) {
            $children[] = $child;
        }
        foreach ($children as $child) {
            if ($child instanceof DOMElement && $child->namespaceURI === self::NS_DOCBOOK && $child->localName === 'para') {
                $blocks[] = $child;
                $loose = null;
                continue;
            }
            if ($child instanceof DOMElement && $this->isStructural($child)) {
                $this->collectBlocks($child, $document, $blocks);
                $loose = null;
                continue;
            }
            if ($child->nodeType === XML_TEXT_NODE && trim($child->nodeValue) === '') {
                continue;
            }
            // Inline content directly inside a cell or item: keep it in a paragraph of its own.
            if ($loose === null) {
                $loose = $document->createElementNS(self::NS_DOCBOOK, 'para');
                $blocks[] = $loose;
            }
            $loose->appendChild($child);
        }
    }

    private function isStructural(DOMElement $element)
    {
        return in_array($element->localName, array(
            'itemizedlist', 'orderedlist', 'listitem', 'informaltable', 'table', 'tgroup', 'thead', 'tbody',
            'tfoot', 'tr', 'td', 'th', 'row', 'entry', 'blockquote', 'caption', 'title',
        ), true);
    }

    /**
     * Custom styles wrap their text in <ezcontent>; the text stays, the style goes.
     */
    private function unwrapCustomStyle(DOMElement $node, DOMDocument $document)
    {
        $content = null;
        foreach ($node->childNodes as $child) {
            if ($child instanceof DOMElement && $child->localName === 'ezcontent') {
                $content = $child;
                break;
            }
        }
        $parent = $node->parentNode;
        if ($content === null) {
            $parent->removeChild($node);

            return;
        }
        if ($node->localName === 'eztemplate') {
            $para = $document->createElementNS(self::NS_DOCBOOK, 'para');
            while ($content->firstChild !== null) {
                $para->appendChild($content->firstChild);
            }
            $parent->replaceChild($para, $node);

            return;
        }
        while ($content->firstChild !== null) {
            $parent->insertBefore($content->firstChild, $node);
        }
        $parent->removeChild($node);
    }
}
