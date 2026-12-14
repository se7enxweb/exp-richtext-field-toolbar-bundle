/*
 * This file is part of the se7enxweb/exp-richtext-field-toolbar-bundle package.
 *
 * Copyright (C) 7x (se7enx.com). All rights reserved.
 * License: GNU General Public License v2.0 (or any later version); SPDX-License-Identifier: GPL-2.0-or-later
 *
 * Applies per-field RichText limits to each online editor (CKEditor 5) instance of the admin UI.
 * The admin UI fires "ibexa-ckeditor:configure" on <body> right before it creates an editor, with the editor
 * container and the config it is about to use. For a limited field this script
 *   1. keeps only the toolbar buttons the field's profile allows, and
 *   2. adds a tiny plugin that tells the editor model the other formats do not exist, so they cannot be
 *      created by keyboard shortcuts, autoformat or paste either (pasted headings arrive as paragraphs).
 * The server applies the same limits again on save.
 */
(function (window, document) {
    'use strict';

    if (window.expRichTextFieldLimitsLoaded) {
        return;
    }
    window.expRichTextFieldLimitsLoaded = true;

    var FIELD_NAME_PATTERN = /\[fieldsData\]\[([^\]]+)\]/;

    function readLimits() {
        var node = document.getElementById('exp-richtext-field-limits');

        if (!node) {
            return null;
        }
        try {
            return JSON.parse(node.textContent);
        } catch (error) {
            console.warn('exp-richtext-field-toolbar: invalid limits data', error);

            return null;
        }
    }

    function fieldIdentifierOf(container) {
        var fieldNode = container.closest('.ibexa-field-edit');
        var textarea = fieldNode ? fieldNode.querySelector('textarea[name]') : null;
        var match = textarea ? FIELD_NAME_PATTERN.exec(textarea.getAttribute('name')) : null;

        return match ? match[1] : null;
    }

    function customTagNames() {
        var richText = window.ibexa && window.ibexa.richText ? window.ibexa.richText : {};

        return Object.keys(richText.customTags || {});
    }

    function filterToolbar(items, allowed) {
        var kept = [];

        items.forEach(function (item) {
            var name = typeof item === 'string' ? item : (item && item.label) || '';

            if (allowed.indexOf(name) === -1) {
                return;
            }
            if (name === '|' && (kept.length === 0 || kept[kept.length - 1] === '|')) {
                return;
            }
            kept.push(item);
        });
        while (kept.length && kept[kept.length - 1] === '|') {
            kept.pop();
        }

        return kept;
    }

    function limitsPlugin(blocked) {
        var attributes = blocked.attributes || [];
        var elements = blocked.elements || [];

        return function ExpRichTextFieldLimits(editor) {
            var schema = editor.model.schema;

            schema.addAttributeCheck(function (context, attributeName) {
                if (attributes.indexOf(attributeName) !== -1) {
                    return false;
                }
            });
            schema.addChildCheck(function (context, childDefinition) {
                if (childDefinition && elements.indexOf(childDefinition.name) !== -1) {
                    return false;
                }
            });
        };
    }

    var limits = readLimits();

    if (!limits || !limits.fields) {
        return;
    }

    document.body.addEventListener('ibexa-ckeditor:configure', function (event) {
        var detail = event.detail || {};
        var config = detail.config;
        var identifier = detail.container ? fieldIdentifierOf(detail.container) : null;
        var field = identifier ? limits.fields[identifier] : null;

        if (!config || !field) {
            return;
        }

        var allowed = field.buttons.slice();

        if (field.formats.indexOf('custom_tag') !== -1) {
            allowed = allowed.concat(customTagNames());
        }
        if (config.toolbar && Array.isArray(config.toolbar.items)) {
            config.toolbar.items = filterToolbar(config.toolbar.items, allowed);
        }
        config.plugins = (config.plugins || []).concat([limitsPlugin(field.blocked || {})]);

        var fieldNode = detail.container.closest('.ibexa-field-edit');

        if (fieldNode) {
            fieldNode.setAttribute('data-exp-richtext-profile', field.profile);
        }
    });
})(window, window.document);
