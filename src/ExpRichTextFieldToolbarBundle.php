<?php
/**
 * This file is part of the se7enxweb/exp-richtext-field-toolbar-bundle package.
 *
 * @copyright Copyright (C) 7x (se7enx.com). All rights reserved.
 * @license GNU General Public License v2.0 (or any later version); SPDX-License-Identifier: GPL-2.0-or-later
 */
namespace Se7enxweb\ExpRichTextFieldToolbarBundle;

use Se7enxweb\ExpRichTextFieldToolbarBundle\DependencyInjection\ExpRichTextFieldToolbarExtension;
use Symfony\Component\DependencyInjection\Extension\ExtensionInterface;
use Symfony\Component\HttpKernel\Bundle\Bundle;

/**
 * Per-field RichText limits for Exponential Platform: each RichText field definition can get its own editor
 * toolbar and set of allowed formats, and the same limits are enforced when content is saved.
 */
class ExpRichTextFieldToolbarBundle extends Bundle
{
    public function getContainerExtension(): ?ExtensionInterface
    {
        if ($this->extension === null) {
            $this->extension = new ExpRichTextFieldToolbarExtension();
        }

        return $this->extension ?: null;
    }
}
