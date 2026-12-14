<?php
/**
 * This file is part of the se7enxweb/exp-richtext-field-toolbar-bundle package.
 *
 * @copyright Copyright (C) 7x (se7enx.com). All rights reserved.
 * @license GNU General Public License v2.0 (or any later version); SPDX-License-Identifier: GPL-2.0-or-later
 */

namespace Se7enxweb\ExpRichTextFieldToolbarBundle\Config;

/**
 * Answers "which limits apply to field X of content type Y?".
 *
 * Field keys in the configuration are "<content type identifier>/<field identifier>". The content type part may be
 * "*" to match the field identifier in every content type; an exact content type always wins over "*".
 * A field without a matching key is not limited at all (the full site access toolbar, nothing stripped).
 */
class FieldProfileResolver
{
    /** @var array<string, array{formats: string[], extra_buttons: string[]}> */
    private $profiles;

    /** @var array<string, string> */
    private $fields;

    /** @var string */
    private $enforcement;

    /**
     * @param array<string, array{formats: string[], extra_buttons?: string[]}> $profiles
     * @param array<string, string> $fields
     * @param string $enforcement strip|reject|off
     */
    public function __construct(array $profiles, array $fields, $enforcement = 'strip')
    {
        $this->profiles = array();
        foreach ($profiles as $name => $profile) {
            $this->profiles[(string) $name] = array(
                'formats' => array_values(isset($profile['formats']) ? $profile['formats'] : array()),
                'extra_buttons' => array_values(isset($profile['extra_buttons']) ? $profile['extra_buttons'] : array()),
            );
        }
        $this->fields = $fields;
        $this->enforcement = (string) $enforcement;
    }

    /**
     * @return string strip|reject|off
     */
    public function getEnforcement()
    {
        return $this->enforcement;
    }

    /**
     * @return string|null the profile name, or null when the field is not limited
     */
    public function resolveProfileName($contentTypeIdentifier, $fieldIdentifier)
    {
        $exact = $contentTypeIdentifier . '/' . $fieldIdentifier;
        if (isset($this->fields[$exact])) {
            return $this->fields[$exact];
        }
        $any = '*/' . $fieldIdentifier;
        if (isset($this->fields[$any])) {
            return $this->fields[$any];
        }

        return null;
    }

    /**
     * @return array{name: string, formats: string[], extra_buttons: string[]}|null
     */
    public function resolve($contentTypeIdentifier, $fieldIdentifier)
    {
        $name = $this->resolveProfileName($contentTypeIdentifier, $fieldIdentifier);
        if ($name === null || !isset($this->profiles[$name])) {
            return null;
        }

        return array('name' => $name) + $this->profiles[$name];
    }

    /**
     * The browser configuration for one content type: field identifier => what its editor may show and create.
     *
     * @param string[] $fieldIdentifiers the RichText fields of that content type
     *
     * @return array<string, array{profile: string, formats: string[], buttons: string[], blocked: array{attributes: string[], elements: string[]}}>
     */
    public function browserConfigFor($contentTypeIdentifier, array $fieldIdentifiers)
    {
        $result = array();
        foreach ($fieldIdentifiers as $fieldIdentifier) {
            $profile = $this->resolve($contentTypeIdentifier, $fieldIdentifier);
            if ($profile === null) {
                continue;
            }
            $result[$fieldIdentifier] = array(
                'profile' => $profile['name'],
                'formats' => $profile['formats'],
                'buttons' => FormatCatalog::allowedButtons($profile['formats'], $profile['extra_buttons']),
                'blocked' => FormatCatalog::blockedModel($profile['formats']),
            );
        }

        return $result;
    }
}
