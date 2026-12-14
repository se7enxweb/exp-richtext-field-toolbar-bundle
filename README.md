# exp-richtext-field-toolbar-bundle

Give every RichText field its own editor. A short "summary" field can offer bold, italic and link only, while the
"body" field of the same content type keeps headings and lists, and neither of them takes tables or embeds. The
same limits are enforced when content is saved, so pasted content, REST payloads and PHP API scripts obey them too.

## What it solves

Out of the box, Exponential Platform configures the online editor (CKEditor 5) toolbar per site access: every
RichText field in the admin gets the same buttons. Editors can put a table into a teaser or a heading into a
caption, and templates that expect two lines of text break. This bundle adds:

- **per-field profiles**: named sets of allowed formats, mapped to "<content type>/<field>" in YAML;
- **an editor that matches**: only the profile's buttons are shown, and the other formats are removed from the
  editor model, so keyboard shortcuts, autoformat and paste cannot create them either;
- **server-side enforcement**: on every create and update the disallowed parts are stripped (text kept) or the save
  is rejected with a field validation error.

## Install

```bash
composer require se7enxweb/exp-richtext-field-toolbar-bundle:^1.0
```

Register `Se7enxweb\ExpRichTextFieldToolbarBundle\ExpRichTextFieldToolbarBundle::class => ['all' => true]` in
`config/bundles.php` (Flex does it), then run `bin/console assets:install public --symlink --relative` and
`bin/console cache:clear`. Details: [doc/INSTALL.md](doc/INSTALL.md).

## Configure

`config/packages/exp_richtext_field_toolbar.yaml`:

```yaml
exp_richtext_field_toolbar:
    enforcement: strip
    profiles:
        inline_only:
            formats: [bold, italic, link]
        body_basic:
            formats: [heading, bold, italic, underline, link, anchor, list, blockquote, alignment, special_characters]
    fields:
        article/intro: inline_only
        article/body: body_basic
        "*/teaser": inline_only
```

All formats, enforcement modes and an API example: [doc/USAGE.md](doc/USAGE.md).

## How it works

| Part | File |
|---|---|
| Format catalog (buttons, editor model, DocBook rules) | `src/Config/FormatCatalog.php` |
| Field to profile lookup | `src/Config/FieldProfileResolver.php` |
| Editor limits (admin UI) | `src/Component/FieldLimitsScriptComponent.php`, `src/Resources/public/js/exp-richtext-field-toolbar.js` |
| Save-time enforcement | `src/EventSubscriber/RichTextFieldLimitSubscriber.php`, `src/Sanitizer/DocBookFormatSanitizer.php` |

## Compatibility

| Exponential Platform | PHP | Editor |
|---|---|---|
| 5.x (Ibexa-5-compatible DXP, RichText field type and admin UI) | 8.3 - 8.6 (code is PHP 7.4 syntax) | CKEditor 5 |

**Older installs:** 4.x platforms use the same CKEditor 5 event but load admin components differently; 3.x and the
5.4 / 4.7 legacy kernels use AlloyEditor or the legacy online editor, where toolbars are configured per class
attribute in INI files instead.

## Tests

```bash
php tests/run.php
```

## License

GNU General Public License v2.0 or later. See [LICENSE](LICENSE). Copyright (C) 7x (se7enx.com).
