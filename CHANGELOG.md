# Changelog

All notable changes to CS Kunena SEO will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### 📦 New Features (first version, 1.0.0)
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
- **Descriptions without BBCode**: Kunena copies an area's description into the page description with its BBCode (`[url=…]`) and cuts it in the middle of a tag. The plugin rebuilds the meta, Open Graph and Twitter descriptions as plain text, cut at a word (160 characters by default).
- **Better social sharing**: the first picture in the post (or the fallback image) replaces Kunena's e-mail banner or the poster's avatar as `og:image` / `twitter:image`, and `og:url` is the canonical address instead of whichever variant was opened.
- **Works with 4SEO and other SEO extensions**: the plugin corrects the page right after Kunena builds it, before 4SEO reads the canonical and description, so 4SEO keeps working with the corrected values.
- **Never breaks a forum page**: if anything goes wrong, the page keeps Kunena's own head and a warning is logged.
- **Settings** for each fix (all on by default), a site address and "force https" for sites behind a proxy, text length, number of replies, view count on/off, author profile links, the fallback image and the description length.
- **File check** on the settings page (Joomla-Brain shipped-file integrity check).
- **Switched on at install**: there is nothing to set up first. A note appears if Kunena isn't installed yet.
- **Updates through Joomla** from cybersalt.com, with the Changelog button.

### 🔒 Security (review before first release, December 11, 2026; every finding fixed)
- **Members-only and offline forums**: with Kunena's "Registered Users Only" on, a guest gets Kunena's 403 notice; with "Forum Offline" on, everyone but admins gets the 503 notice. The plugin now adds nothing to those pages (it checks both settings and the page's status), so no post text reaches them.
- **"Hide Replies For Guests"** (Kunena's teaser setting) is respected: guests' structured data has no replies.
- **Hidden tags written oddly** (`[confidential<TAB>]`, `[hide"x"]`) are recognised the way Kunena's own parser reads them, so their text stays hidden.
- **An image attached inside a hidden block** is never used as the topic image or share image.
- **The share image never comes from an unapproved first post.**
- **Very long or crafted posts** are read only up to a size limit, so they can't slow pages down.
- "[Solved]" and other words in square brackets are no longer treated as BBCode, and a literal "<" no longer cuts the rest of a post's text.

### 🧪 Tested
- **Joomla 6.1.4 / PHP 8.3 / Kunena 7.1.1** (local test site, December 11, 2026): topic, area, index and address variants before and after; a topic with `[confidential]`, `[hide]`, `[spoiler]`, `[code]`, a literal `</script>` and a held reply (none of the hidden text or the held reply appears, the script tag can't be closed early); a Registered-only topic (guests get 401 and no structured data); Kunena's "Registered Users Only" (403, nothing added), "Forum Offline" (503, nothing added) and "Hide Replies For Guests" (no replies); 41 checks of the BBCode-to-text rules (`tests/bbcode-text.php`).
