# CS Kunena SEO

A Joomla system plugin that fixes what [Kunena](https://www.kunena.org/) tells search engines about your forum.

## What it fixes

| Kunena does | CS Kunena SEO makes it |
|---|---|
| Canonical as a short address (`/forum/area/12-topic`) | The full address (`https://www.example.com/forum/area/12-topic`) |
| No canonical on area pages or the forum index | The area's own address (`?start=N` after page 1); the forum home address when it opens on the index, else the Index page |
| `DiscussionForumPosting` with no post text, the e-mail banner as image, the **last replier** as author, an invalid `InteractionCounter` type, no replies | Post text, the topic starter as author, a real image, `CommentAction` / `ViewAction` counters, approved replies as `comment` |
| Area description BBCode (`[url=…]`) in the meta, Open Graph and Twitter descriptions, cut mid-tag | Plain text cut at a word |
| E-mail banner or avatar as the share image; `og:url` = the address as typed | The post's first picture (or your fallback image); `og:url` = the canonical |

Text a guest can't see (`[confidential]`, `[hide]`, `[spoiler]`, `[private]`), replies waiting for approval and topics in areas guests can't read are never included.

## Requirements

- Joomla 5.0+ or 6.x, PHP 8.1+
- Kunena 6.2+ or 7.x

## Installation

Install the zip through System → Install → Extensions. The plugin switches itself on; every fix is on by default. Clear the site cache, then test a topic with [Google's Rich Results Test](https://search.google.com/test/rich-results).

## Configuration

System → Plugins → **System - CS Kunena SEO**. Three tabs: Canonical, Structured data, Descriptions and sharing. Each option has help text.

The plugin works at `onAfterDispatch`, after Kunena has built the page and before SEO extensions such as 4SEO read the canonical and description (`onBeforeCompileHead`), so they keep working with the corrected values.

## MCP for Joomla

The free **MCP for CS Kunena SEO** add-on (in [cs-mcp-for-j-addons-free](https://github.com/cybersalt/cs-mcp-for-j-addons-free)) gives AI clients connected through MCP for J the status, every setting, and a guest check of any forum page.

## Building

```powershell
.\build.ps1
```

Writes `integrity.json`, then zips `plg_system_cskunenaseo` with 7-Zip as `plg_system_cskunenaseo_v<version>_<YYYYMMDD>_<HHMM>.zip`.

## Tests

```bash
php tests/bbcode-text.php
```

## License

GNU General Public License version 2 or later.

## Author

[Cybersalt](https://cybersalt.com), support@cybersalt.com
