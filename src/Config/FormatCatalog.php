<?php
/**
 * This file is part of the se7enxweb/exp-richtext-field-toolbar-bundle package.
 *
 * @copyright Copyright (C) 7x (se7enx.com). All rights reserved.
 * @license GNU General Public License v2.0 (or any later version); SPDX-License-Identifier: GPL-2.0-or-later
 */

namespace Se7enxweb\ExpRichTextFieldToolbarBundle\Config;

/**
 * The one place that knows what a "format" is.
 *
 * A format is an editor-level feature such as "bold" or "table". For each one the catalog lists:
 *  - buttons:    the online editor (CKEditor 5) toolbar items that create it,
 *  - attributes: the editor model attributes it adds to text (blocked in the browser when not allowed),
 *  - elements:   the editor model elements it adds (blocked in the browser when not allowed),
 *  - docbook:    how the stored DocBook XML expresses it, and what the server does with it when it is not allowed.
 *
 * Paragraphs and plain text are always allowed; they are not a format.
 */
final class FormatCatalog
{
    /** Toolbar items that never create content and are always kept. */
    const NEUTRAL_BUTTONS = array('|', '-', 'ibexaMoveUp', 'ibexaMoveDown');

    /**
     * @return array<string, array{buttons: string[], attributes: string[], elements: string[], docbook: array<int, array{xpath: string, action: string}>}>
     */
    public static function all()
    {
        return array(
            'bold' => array(
                'buttons' => array('bold'),
                'attributes' => array('bold'),
                'elements' => array(),
                'docbook' => array(array('xpath' => "//d:emphasis[@role='strong' or @role='bold']", 'action' => 'unwrap')),
            ),
            'italic' => array(
                'buttons' => array('italic'),
                'attributes' => array('italic'),
                'elements' => array(),
                'docbook' => array(array('xpath' => "//d:emphasis[not(@role) or @role='' or @role='italic']", 'action' => 'unwrap')),
            ),
            'underline' => array(
                'buttons' => array('underline'),
                'attributes' => array('underline'),
                'elements' => array(),
                'docbook' => array(array('xpath' => "//d:emphasis[@role='underlined']", 'action' => 'unwrap')),
            ),
            'strikethrough' => array(
                'buttons' => array('strikethrough'),
                'attributes' => array('strikethrough'),
                'elements' => array(),
                'docbook' => array(array('xpath' => "//d:emphasis[@role='strikedthrough']", 'action' => 'unwrap')),
            ),
            'subscript' => array(
                'buttons' => array('subscript'),
                'attributes' => array('subscript'),
                'elements' => array(),
                'docbook' => array(array('xpath' => '//d:subscript', 'action' => 'unwrap')),
            ),
            'superscript' => array(
                'buttons' => array('superscript'),
                'attributes' => array('superscript'),
                'elements' => array(),
                'docbook' => array(array('xpath' => '//d:superscript', 'action' => 'unwrap')),
            ),
            'link' => array(
                'buttons' => array('ibexaLink'),
                'attributes' => array('ibexaLinkHref', 'linkHref'),
                'elements' => array(),
                'docbook' => array(array('xpath' => '//d:link', 'action' => 'unwrap')),
            ),
            'anchor' => array(
                'buttons' => array('ibexaAnchor'),
                'attributes' => array('anchor'),
                'elements' => array(),
                'docbook' => array(
                    array('xpath' => '//d:anchor', 'action' => 'remove'),
                    array('xpath' => '//d:*[@xml:id]', 'action' => 'drop_xml_id'),
                ),
            ),
            'heading' => array(
                'buttons' => array('heading'),
                'attributes' => array(),
                'elements' => array('heading1', 'heading2', 'heading3', 'heading4', 'heading5', 'heading6'),
                'docbook' => array(array('xpath' => '//d:section/d:title', 'action' => 'to_para')),
            ),
            'list' => array(
                'buttons' => array('bulletedList', 'numberedList'),
                'attributes' => array('listType', 'listItemId', 'listIndent'),
                'elements' => array('listItem'),
                'docbook' => array(array('xpath' => '//d:itemizedlist | //d:orderedlist', 'action' => 'flatten')),
            ),
            'table' => array(
                'buttons' => array('insertTable'),
                'attributes' => array(),
                'elements' => array('table'),
                'docbook' => array(array('xpath' => '//d:informaltable | //d:table', 'action' => 'flatten')),
            ),
            'blockquote' => array(
                'buttons' => array('blockQuote'),
                'attributes' => array(),
                'elements' => array('blockQuote'),
                'docbook' => array(array('xpath' => '//d:blockquote', 'action' => 'flatten')),
            ),
            'formatted' => array(
                'buttons' => array('ibexaFormatted'),
                'attributes' => array(),
                'elements' => array('formatted'),
                'docbook' => array(array('xpath' => '//d:programlisting | //d:literallayout', 'action' => 'to_para')),
            ),
            'alignment' => array(
                'buttons' => array('alignment'),
                'attributes' => array('alignment'),
                'elements' => array(),
                'docbook' => array(array('xpath' => '//d:*[@ezxhtml:textalign]', 'action' => 'drop_textalign')),
            ),
            'embed' => array(
                'buttons' => array('ibexaEmbed', 'ibexaEmbedImage', 'ibexaUploadImage', 'ibexaEmbedInline'),
                'attributes' => array(),
                'elements' => array('embed', 'embedImage', 'embedInline'),
                'docbook' => array(array('xpath' => '//d:ezembed | //d:ezembedinline', 'action' => 'remove')),
            ),
            'custom_tag' => array(
                'buttons' => array(),
                'attributes' => array(),
                'elements' => array('customTag', 'inlineCustomTag'),
                'docbook' => array(array('xpath' => "//d:eztemplate[not(@type='style')] | //d:eztemplateinline[not(@type='style')]", 'action' => 'remove')),
            ),
            'custom_style' => array(
                'buttons' => array('ibexaCustomStyleInline'),
                'attributes' => array(),
                'elements' => array(),
                'docbook' => array(array('xpath' => "//d:eztemplate[@type='style'] | //d:eztemplateinline[@type='style']", 'action' => 'unwrap_content')),
            ),
            'custom_attributes' => array(
                'buttons' => array('ibexaCustomAttributes'),
                'attributes' => array(),
                'elements' => array(),
                'docbook' => array(),
            ),
            'special_characters' => array(
                'buttons' => array('specialCharacters'),
                'attributes' => array(),
                'elements' => array(),
                'docbook' => array(),
            ),
        );
    }

    /**
     * @return string[]
     */
    public static function names()
    {
        return array_keys(self::all());
    }

    /**
     * Toolbar items a profile may show: neutral items, the buttons of its formats, and its extra buttons.
     *
     * @param string[] $formats
     * @param string[] $extraButtons
     *
     * @return string[]
     */
    public static function allowedButtons(array $formats, array $extraButtons = array())
    {
        $all = self::all();
        $buttons = self::NEUTRAL_BUTTONS;
        foreach ($formats as $format) {
            if (isset($all[$format])) {
                $buttons = array_merge($buttons, $all[$format]['buttons']);
            }
        }

        return array_values(array_unique(array_merge($buttons, $extraButtons)));
    }

    /**
     * Editor model attributes and elements to block for the formats a profile does NOT allow.
     *
     * @param string[] $formats
     *
     * @return array{attributes: string[], elements: string[]}
     */
    public static function blockedModel(array $formats)
    {
        $attributes = array();
        $elements = array();
        foreach (self::all() as $name => $definition) {
            if (in_array($name, $formats, true)) {
                continue;
            }
            $attributes = array_merge($attributes, $definition['attributes']);
            $elements = array_merge($elements, $definition['elements']);
        }

        return array(
            'attributes' => array_values(array_unique($attributes)),
            'elements' => array_values(array_unique($elements)),
        );
    }
}
