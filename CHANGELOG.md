# Changelog

All notable changes to CS Kunena SEO will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.1] - 2026-12-19

### 🐛 Bug Fixes
- **Forum index canonical on forums that open on Recent Topics**: Kunena's own install opens the forum home menu item on Recent Topics, not on the category index. 1.0.0 still pointed `/forum/index` at the forum home address, telling search engines the category index was a copy of Recent Topics. The index's canonical now goes to the forum home only when that item opens on the index (its Default Page), otherwise to the Index menu item. Forums whose home opens on the index see no change.
- **Menu items a visitor can't open are no longer used for the forum index address**: the menu lookup asked Joomla for `access = true`, which matches every access level, so a Registered-only Kunena home or Index item could become the canonical guests and search engines see. Joomla now applies the visitor's own access levels.
- **Index pages limited to some sections** (a Category Index menu item with sections chosen) no longer get the whole forum index's canonical, and are never picked as the forum index address.
- **Sites without search engine friendly URLs**: addresses kept their query string cut off, so area and index canonicals became `/index.php` (the site home page). The query string is now kept when SEF URLs are off (`&start=N` on later area pages), and a canonical cut down to a bare `/index.php` on a forum page (what Kunena's own topic canonical becomes on such sites) is replaced with the page's own address.

## [1.0.0] - 2026-12-19

### 📦 New Features (first version)
- **Full canonical addresses on every Kunena page**: Kunena writes its canonical as a short address (`/forum/area/12-topic`). The plugin turns it into the full address (`https://www.example.com/forum/area/12-topic`), which is what Google asks for. The topic's own canonical already points every variant of the address (`/forum/area/12-topic`, `?start=0`, `?utm_…`) at the clean first page; that is kept.
- **Canonical on area (category) pages**: Kunena gives area pages none, and an area can answer at more than one address. The plugin adds the area's own address, with `?start=N` on page 2 and later. A canonical another extension or the template already set is kept, unless "Replace an existing canonical" is on.
- **Canonical on the forum index**: `/forum` and `/forum/index` now count as one page, the address of the Kunena home menu item.
- **Google-ready structured data for every topic**: Kunena's own `DiscussionForumPosting` is replaced by one that follows Google's discussion-forum guidelines:
  - the post text (`text`), cut at a word at 5,000 characters by default;
  - the person who **started** the topic as `author` (Kunena names whoever replied last), with their profile address only when Kunena lets a guest open profiles;
  - a real `image`: the first picture in the first post, then its first image attachment, then a fallback image you choose; never Kunena's e-mail banner or an avatar;
  - valid `interactionStatistic` counters: replies (`CommentAction`) and views (`ViewAction`), instead of the invalid "InteractionCounter";
  - the approved replies as `comment` entries (author, date, text, address), oldest first, 20 by default;
  - `isPartOf` the area, `mainEntityOfPage` and `url` as the canonical address, `dateModified` when the post was edited, `creativeWorkStatus: Locked` on locked topics.
- **Hidden content stays hidden**: text inside `[confidential]`, `[hide]`, `[spoiler]` and `[private]`, quotes, replies waiting for approval, deleted posts, and topics in areas a guest can't read never reach the structured data. An opening hidden tag that is never closed cuts the rest of the post.
- **Descriptions without BBCode**: Kunena copies an area's description into the page description with its BBCode (`[url=…]`) and cuts it in the middle of a tag. The plugin rebuilds the meta, Open Graph and Twitter descriptions as plain text, cut at a word (160 characters by default). Area descriptions with no BBCode are rebuilt too, since Kunena cuts them mid-word and adds "...".
- **Topic descriptions keep the words of links**: Kunena builds a topic's description from the first post but drops the words inside links, so "we bought [url=…]Energize Themes[/url]" became "we bought ." in search results. The plugin rebuilds the meta, Open Graph and Twitter descriptions with the link words kept (page 2 and later keep Kunena's "- Page N"). Only a description Kunena wrote itself is replaced; one set by a menu item or another extension stays.
- **E-mail addresses stay out** of descriptions and structured data while Joomla's "Content - Email Cloaking" plugin is on, as in Kunena's own descriptions.
- **Better social sharing**: the first picture in the post (or the fallback image) replaces Kunena's e-mail banner or the poster's avatar as `og:image` / `twitter:image`, and `og:url` is the canonical address instead of whichever variant was opened.
- **Works with 4SEO and other SEO extensions**: the plugin corrects the page right after Kunena builds it, before 4SEO reads the canonical and description, so 4SEO keeps working with the corrected values.
- **Never breaks a forum page**: if anything goes wrong, the page keeps Kunena's own head and a warning is logged.
- **Settings** for each fix (all on by default), a site address and "force https" for sites behind a proxy, text length, number of replies, view count on/off, author profile links, the fallback image and the description length.
- **File check** on the settings page (Joomla-Brain shipped-file integrity check).
- **Switched on at install**: there is nothing to set up first. A note appears if Kunena isn't installed yet.
- **Updates through Joomla** from cybersalt.com, with the Changelog button.
- **17 languages**: English, Czech, Dutch, French, German, Greek, Italian, Japanese, Norwegian (Bokmål and Nynorsk), Polish, Portuguese (Brazil), Russian, Simplified Chinese, Spanish, Swedish and Turkish.

### 🔒 Security (review before first release, December 11, 2026; every finding fixed)
- **Members-only and offline forums**: with Kunena's "Registered Users Only" on, a guest gets Kunena's 403 notice; with "Forum Offline" on, everyone but admins gets the 503 notice. The plugin now adds nothing to those pages (it checks both settings and the page's status), so no post text reaches them.
- **"Hide Replies For Guests"** (Kunena's teaser setting) is respected: guests' structured data has no replies.
- **Hidden tags written oddly** (`[confidential<TAB>]`, `[hide"x"]`) are recognised the way Kunena's own parser reads them, so their text stays hidden.
- **An image attached inside a hidden block** is never used as the topic image or share image.
- **The share image never comes from an unapproved first post.**
- **Very long or crafted posts** are read only up to a size limit, so they can't slow pages down.
- "[Solved]" and other words in square brackets are no longer treated as BBCode, and a literal "<" no longer cuts the rest of a post's text.

### 🔒 Security (second review, of the description changes, December 19, 2026; every finding fixed)
- **No slow pages from crafted posts**: the e-mail address filter reads a capped amount of text with patterns that take the same time however a post is written, also on servers where PHP's fast pattern engine is off.
- **E-mail addresses written oddly** (split by BBCode, written as an HTML entity, at an IP address, `localhost` or a non-Latin domain) are left out too.
- **Area page 2 and later keep their "- Page N"** description, and a menu item's own description is never replaced; only text exactly as Kunena wrote it is.
- Kunena's own text-cleaning (which runs the site's content plugins) is called only for the description forms a page actually has.
- A first post that is only a link now gets the link's words as its description, and one that is all hidden text gets the subject.

### 🧪 Tested
- **Joomla 5.4.12 and Joomla 6.2.2 / PHP 8.4 / Kunena 7.1.1** (local test sites, December 19, 2026): a topic whose first lines have links, an em dash, an e-mail address and a `[confidential]` block (link words kept, dash kept, address and hidden text absent), a 13-post topic's page 2, area descriptions with and without BBCode. On a staging copy of a live forum with 4SEO and 4SEF: area pages, their `/forum/<area>` addresses and the forum index get one full canonical; the home page and product pages are unchanged.
- **Joomla 6.1.4 / PHP 8.3 / Kunena 7.1.1** (local test site, December 11, 2026): topic, area, index and address variants before and after; a topic with `[confidential]`, `[hide]`, `[spoiler]`, `[code]`, a literal `</script>` and a held reply (none of the hidden text or the held reply appears, the script tag can't be closed early); a Registered-only topic (guests get 401 and no structured data); Kunena's "Registered Users Only" (403, nothing added), "Forum Offline" (503, nothing added) and "Hide Replies For Guests" (no replies); 41 checks of the BBCode-to-text rules (`tests/bbcode-text.php`).
