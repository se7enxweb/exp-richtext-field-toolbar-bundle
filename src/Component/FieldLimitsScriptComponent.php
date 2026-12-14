<?php
/**
 * This file is part of the se7enxweb/exp-richtext-field-toolbar-bundle package.
 *
 * @copyright Copyright (C) 7x (se7enx.com). All rights reserved.
 * @license GNU General Public License v2.0 (or any later version); SPDX-License-Identifier: GPL-2.0-or-later
 */

namespace Se7enxweb\ExpRichTextFieldToolbarBundle\Component;

use Ibexa\Contracts\Core\Repository\Values\ContentType\ContentType;
use Ibexa\Contracts\TwigComponents\ComponentInterface;
use Se7enxweb\ExpRichTextFieldToolbarBundle\Config\FieldProfileResolver;
use Symfony\Component\Asset\Packages;

/**
 * Prints, in front of the content create and edit forms, the limits of the RichText fields of the content type
 * being edited (as JSON data) and the small script that applies them to each editor instance.
 *
 * Nothing is printed for a content type without limited fields, so other forms are untouched.
 */
class FieldLimitsScriptComponent implements ComponentInterface
{
    const SCRIPT_PATH = 'bundles/exprichtextfieldtoolbar/js/exp-richtext-field-toolbar.js';

    /** @var FieldProfileResolver */
    private $resolver;

    /** @var Packages */
    private $packages;

    public function __construct(FieldProfileResolver $resolver, Packages $packages)
    {
        $this->resolver = $resolver;
        $this->packages = $packages;
    }

    public function render(array $parameters = array()): string
    {
        if (!isset($parameters['content_type']) || !$parameters['content_type'] instanceof ContentType) {
            return '';
        }
        $contentType = $parameters['content_type'];

        $richTextFields = array();
        foreach ($contentType->getFieldDefinitions() as $definition) {
            if ($definition->fieldTypeIdentifier === 'ibexa_richtext') {
                $richTextFields[] = $definition->identifier;
            }
        }
        $fields = $this->resolver->browserConfigFor($contentType->identifier, $richTextFields);
        if (empty($fields)) {
            return '';
        }

        $json = json_encode(
            array('contentType' => $contentType->identifier, 'fields' => $fields),
            JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES
        );

        return '<script type="application/json" id="exp-richtext-field-limits">' . $json . '</script>' . "\n"
            . '<script src="' . htmlspecialchars($this->packages->getUrl(self::SCRIPT_PATH), ENT_QUOTES, 'UTF-8') . '"></script>' . "\n";
    }
}
