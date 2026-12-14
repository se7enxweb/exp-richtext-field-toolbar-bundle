# Using exp-richtext-field-toolbar-bundle

## Configuration

```yaml
exp_richtext_field_toolbar:
    enforcement: strip          # strip | reject | off
    profiles:
        inline_only:
            formats: [bold, italic, link]
        body_basic:
            formats: [heading, bold, italic, underline, link, anchor, list, blockquote, alignment, special_characters]
            extra_buttons: []   # toolbar items of other bundles to keep
    fields:
        article/intro: inline_only
        article/body: body_basic
        "*/teaser": inline_only # any content type; an exact content type wins
```

A field that is not listed keeps the full site access toolbar and is never changed on save. Paragraphs and plain
text are always allowed.

## Formats

| Format | Toolbar buttons | When not allowed, saving ... |
|---|---|---|
| bold, italic, underline, strikethrough, subscript, superscript | the matching button | unwraps the text |
| link | ibexaLink | unwraps the link text |
| anchor | ibexaAnchor | drops anchors and element ids |
| heading | heading | turns headings into paragraphs |
| list | bulletedList, numberedList | flattens items into paragraphs |
| table | insertTable | flattens cells into paragraphs |
| blockquote | blockQuote | keeps the quoted paragraphs |
| formatted | ibexaFormatted | turns code blocks into paragraphs |
| alignment | alignment | drops the text alignment |
| embed | ibexaEmbed, ibexaEmbedImage, ibexaUploadImage, ibexaEmbedInline | removes embeds |
| custom_tag | every custom tag button | removes custom tags |
| custom_style | ibexaCustomStyleInline | keeps the styled text |
| custom_attributes | ibexaCustomAttributes | (toolbar only) |
| special_characters | specialCharacters | (toolbar only) |

## Enforcement modes

- `strip` (default): the disallowed parts are removed and the rest is saved. Text is never lost. Each strip is
  logged at info level with the content type, field, profile and counts.
- `reject`: the save fails with a `ContentFieldValidationException` naming the formats, e.g.
  "This field does not allow: heading, table." Use it when API clients must fix their payloads.
- `off`: only the editor is limited.

Enforcement runs on `BeforeCreateContentEvent` and `BeforeUpdateContentEvent`, so it covers the admin UI, the PHP
API, REST and imports alike.

## PHP API example

```php
$struct = $contentService->newContentCreateStruct($contentTypeService->loadContentTypeByIdentifier('article'), 'eng-GB');
$struct->setField('intro', '<section xmlns="http://docbook.org/ns/docbook" version="5.0-variant ezpublish-1.0">'
    . '<title ezxhtml:level="2" xmlns:ezxhtml="http://ibexa.co/xmlns/dxp/docbook/xhtml">Big</title><para>Text</para></section>');
$draft = $contentService->createContent($struct, [$locationService->newLocationCreateStruct(2)]);
// With intro => inline_only and enforcement strip, the stored intro is <para>Big</para><para>Text</para>.
```

## Existing content

Limits apply when content is saved. Content stored before a field was limited keeps its formats until the next
edit; the editor then shows it with the limited model, so disallowed parts are converted when the editor loads.

## Limits of this version

- The script is added to the full content create and edit forms; on-the-fly editing dialogs use the full toolbar,
  but the server still enforces the limits there.
