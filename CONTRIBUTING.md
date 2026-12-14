# Contributing to exp-richtext-field-toolbar-bundle

## Before you start

- For a bug, open an issue with the version, the platform version, your `exp_richtext_field_toolbar`
  configuration, the stored XML of the field (or the XML you sent) and what you expected to keep.
- A new format name is public interface: open an issue first.
- Security problems: never in an issue, see [SECURITY.md](SECURITY.md).

## Working on the code

```bash
git clone https://github.com/se7enxweb/exp-richtext-field-toolbar-bundle.git
cd exp-richtext-field-toolbar-bundle
php tests/run.php
for f in $(find src tests -name '*.php'); do php -l "$f"; done
```

## Rules of the code

- PHP 7.4 syntax (no `match`, no constructor promotion, no union types, no enums, no readonly, no nullsafe
  operator), even though the platform itself needs PHP 8.3: the code stays easy to back-port.
- A format lives in exactly one place, `Config\FormatCatalog`: its toolbar buttons, editor model names and DocBook
  rules. A new format needs a line in doc/USAGE.md and a test in tests/run.php.
- Stripping never loses text: inline formats are unwrapped, blocks become paragraphs.
- License header (GPL-2.0-or-later) in every PHP file. American English. No emojis.

## Commits and pull requests

Commit titles start with `Added:`, `Updated:`, `Removed:` or `Renamed:` and say what changed and why.
