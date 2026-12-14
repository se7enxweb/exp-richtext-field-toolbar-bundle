# Changelog

## 1.0.0

- Added: per-field RichText profiles (`exp_richtext_field_toolbar.profiles` and `.fields`), keyed by
  "<content type>/<field>" with `*` for any content type.
- Added: format catalog (bold, italic, underline, strikethrough, subscript, superscript, link, anchor, heading,
  list, table, blockquote, formatted, alignment, embed, custom_tag, custom_style, custom_attributes,
  special_characters) mapping each format to toolbar buttons, editor model names and DocBook rules.
- Added: admin UI script that filters the online editor toolbar per field and blocks the other formats in the
  editor model, so shortcuts, autoformat and paste cannot create them.
- Added: server-side enforcement on content create and update (`strip`, `reject` or `off`); strip keeps all text.
- Added: plain PHP test runner (tests/run.php).
