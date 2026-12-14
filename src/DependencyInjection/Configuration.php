<?php
/**
 * This file is part of the se7enxweb/exp-richtext-field-toolbar-bundle package.
 *
 * @copyright Copyright (C) 7x (se7enx.com). All rights reserved.
 * @license GNU General Public License v2.0 (or any later version); SPDX-License-Identifier: GPL-2.0-or-later
 */
namespace Se7enxweb\ExpRichTextFieldToolbarBundle\DependencyInjection;

use Se7enxweb\ExpRichTextFieldToolbarBundle\Config\FormatCatalog;
use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

/**
 * exp_richtext_field_toolbar:
 *     enforcement: strip            # strip | reject | off
 *     profiles:
 *         <name>:
 *             formats: [bold, italic, link]
 *             extra_buttons: []     # more toolbar items to keep, e.g. a button of another bundle
 *     fields:
 *         "<content type>/<field>": <profile name>    # "*" as content type matches every content type
 */
class Configuration implements ConfigurationInterface
{
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder(ExpRichTextFieldToolbarExtension::ALIAS);
        $formats = FormatCatalog::names();

        $treeBuilder->getRootNode()
            ->children()
                ->enumNode('enforcement')
                    ->info('What saving does with formats a field does not allow: strip them, reject the save, or nothing (editor limits only).')
                    ->values(array('strip', 'reject', 'off'))
                    ->defaultValue('strip')
                ->end()
                ->arrayNode('profiles')
                    ->info('Named sets of allowed formats.')
                    ->useAttributeAsKey('name')
                    ->arrayPrototype()
                        ->children()
                            ->arrayNode('formats')
                                ->info('Allowed formats: ' . implode(', ', $formats) . '. Paragraphs and plain text are always allowed.')
                                ->scalarPrototype()
                                    ->validate()
                                        ->ifNotInArray($formats)
                                        ->thenInvalid('Unknown RichText format %s. Known formats: ' . implode(', ', $formats))
                                    ->end()
                                ->end()
                            ->end()
                            ->arrayNode('extra_buttons')
                                ->info('Additional toolbar item names to keep for this profile.')
                                ->scalarPrototype()->end()
                            ->end()
                        ->end()
                    ->end()
                ->end()
                ->arrayNode('fields')
                    ->info('"<content type identifier>/<field identifier>" => profile name. Use "*" for any content type.')
                    ->useAttributeAsKey('field')
                    ->scalarPrototype()->end()
                    ->validate()
                        ->ifTrue(function ($fields) {
                            foreach (array_keys($fields) as $key) {
                                if (substr_count((string) $key, '/') !== 1) {
                                    return true;
                                }
                            }

                            return false;
                        })
                        ->thenInvalid('Field keys must look like "<content type>/<field>" (or "*/<field>"): %s')
                    ->end()
                ->end()
            ->end()
            ->validate()
                ->ifTrue(function ($config) {
                    foreach ($config['fields'] as $profile) {
                        if (!isset($config['profiles'][$profile])) {
                            return true;
                        }
                    }

                    return false;
                })
                ->thenInvalid('A field refers to a profile that is not defined under "profiles": %s')
            ->end();

        return $treeBuilder;
    }
}
