# Installing exp-richtext-field-toolbar-bundle

Requirements: Exponential Platform 5.x (or an Ibexa-5-compatible DXP) with the RichText field type and the
admin UI, PHP 8.3 or newer (the platform's own minimum; the bundle code itself is PHP 7.4 compatible).

1. Require the package:

   ```bash
   composer require se7enxweb/exp-richtext-field-toolbar-bundle:^1.0
   ```

2. Register the bundle in `config/bundles.php` (Symfony Flex does it for you):

   ```php
   Se7enxweb\ExpRichTextFieldToolbarBundle\ExpRichTextFieldToolbarBundle::class => ['all' => true],
   ```

3. Copy `config/exp_richtext_field_toolbar.yaml.dist` from the package to
   `config/packages/exp_richtext_field_toolbar.yaml` and map your fields (see USAGE.md).

4. Publish the script and clear the cache:

   ```bash
   php bin/console assets:install public --symlink --relative
   php bin/console cache:clear
   ```

5. Open the edit form of a content type with a mapped field and click into the field: the toolbar shows only the
   buttons of its profile.

No webpack/Encore rebuild is needed: the script is a plain file loaded next to the edit form, and it hooks into the
`ibexa-ckeditor:configure` event that the RichText editor fires before it starts.
