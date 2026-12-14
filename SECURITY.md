# Security policy

## Reporting a vulnerability

Please report security problems **privately**, not in a public issue:

- GitHub: <https://github.com/se7enxweb/exp-richtext-field-toolbar-bundle/security/advisories/new> (private vulnerability
  report), or
- email: info@se7enx.com, subject starting with `[exp-richtext-field-toolbar-bundle security]`.

Include the version, a description, steps to reproduce and the impact you see.

## What happens next

We acknowledge a report within 3 working days, assess it within 10, and publish a fix for a confirmed high or
critical issue within 30 days, as a new version (never by changing an existing tag) with a GitHub security advisory.

## Supported versions

| Version | Security fixes |
|---|---|
| 1.x (latest minor) | Yes |

## Scope notes

The limits are a content-shaping feature, not an access control: who may edit a field is still decided by the
platform's roles and policies. The browser part only removes toolbar buttons and editor features; the server part
re-checks every create and update that goes through the content service, so a hand-made request cannot store a
format the field does not allow (unless `enforcement: off`). The configuration printed into the edit page lists
field identifiers and format names only.
