<?php
/**
 * This file is part of the se7enxweb/exp-richtext-field-toolbar-bundle package.
 *
 * @copyright Copyright (C) 7x (se7enx.com). All rights reserved.
 * @license GNU General Public License v2.0 (or any later version); SPDX-License-Identifier: GPL-2.0-or-later
 */
namespace Se7enxweb\ExpRichTextFieldToolbarBundle\DependencyInjection;

use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;

class ExpRichTextFieldToolbarExtension extends Extension
{
    const ALIAS = 'exp_richtext_field_toolbar';

    public function getAlias(): string
    {
        return self::ALIAS;
    }

    public function load(array $configs, ContainerBuilder $container): void
    {
        $config = $this->processConfiguration(new Configuration(), $configs);

        $container->setParameter('exp_richtext_field_toolbar.enforcement', $config['enforcement']);
        $container->setParameter('exp_richtext_field_toolbar.profiles', $config['profiles']);
        $container->setParameter('exp_richtext_field_toolbar.fields', $config['fields']);

        $loader = new YamlFileLoader($container, new FileLocator(__DIR__ . '/../Resources/config'));
        $loader->load('services.yaml');
    }
}
