<?php

/**
 * @package     Cybersalt.Plugin
 * @subpackage  System.CsKunenaSeo
 *
 * @copyright   (C) 2026 Cybersalt. All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Cybersalt\Plugin\System\CsKunenaSeo\Helper;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Uri\Uri;
use Joomla\Registry\Registry;
use Kunena\Forum\Libraries\Attachment\KunenaAttachmentHelper;
use Kunena\Forum\Libraries\Factory\KunenaFactory;
use Kunena\Forum\Libraries\Forum\Category\KunenaCategory;
use Kunena\Forum\Libraries\Forum\Category\KunenaCategoryHelper;
use Kunena\Forum\Libraries\Forum\Message\KunenaMessage;
use Kunena\Forum\Libraries\Forum\Message\KunenaMessageHelper;
use Kunena\Forum\Libraries\Forum\Topic\KunenaTopic;
use Kunena\Forum\Libraries\Forum\Topic\KunenaTopicHelper;
use Kunena\Forum\Libraries\Route\KunenaRoute;
use Kunena\Forum\Libraries\User\KunenaUser;
use Kunena\Forum\Libraries\User\KunenaUserHelper;

/**
 * Works out the canonical addresses and the DiscussionForumPosting markup for
 * Kunena pages. Used by the plugin on each page and by the MCP add-on's
 * preview tools, so both always agree.
 *
 * Everything here reads Kunena through its own helpers and checks access as
 * the CURRENT user: a topic or area the visitor may not read gives null, and
 * only approved posts (hold = 0) are ever read.
 *
 * Kunena 6.2+ and 7.x share these class names.
 *
 * @since  1.0.0
 */
final class KunenaSeoBuilder
{
    /**
     * Kunena's e-mail banner, which Kunena uses as the image of every topic.
     *
     * @var    string
     * @since  1.0.0
     */
    public const KUNENA_BANNER = 'media/kunena/email/hero-wide.png';

    /**
     * @param   Registry  $params  The plugin's settings.
     *
     * @since   1.0.0
     */
    public function __construct(private readonly Registry $params)
    {
    }

    /**
     * Is Kunena installed and its library loadable?
     *
     * @return  boolean
     *
     * @since   1.0.0
     */
    public static function kunenaAvailable(): bool
    {
        if (!class_exists(KunenaTopicHelper::class) && is_dir(JPATH_LIBRARIES . '/kunena/src')) {
            \JLoader::registerNamespace('Kunena\\Forum\\Libraries', JPATH_LIBRARIES . '/kunena/src');
        }

        return class_exists(KunenaTopicHelper::class) && class_exists(KunenaFactory::class);
    }

    /**
     * Scheme, host and port every canonical and JSON-LD address starts with.
     *
     * Order: the plugin's "Site address" setting, then Joomla's $live_site,
     * then the address of the current request. Never ends in a slash.
     *
     * @return  string
     *
     * @since   1.0.0
     */
    public function siteBase(): string
    {
        $configured = trim((string) $this->params->get('site_url', ''));

        if ($configured === '') {
            $configured = trim((string) Factory::getApplication()->get('live_site', ''));
        }

        $base = $configured !== ''
            ? (new Uri($configured))->toString(['scheme', 'host', 'port'])
            : Uri::getInstance()->toString(['scheme', 'host', 'port']);

        if ($base === '' || !preg_match('#^https?://#i', $base)) {
            $base = Uri::getInstance()->toString(['scheme', 'host', 'port']);
        }

        if ((int) $this->params->get('force_https', 0) === 1) {
            $base = preg_replace('#^http://#i', 'https://', $base) ?? $base;
        }

        return rtrim($base, '/');
    }

    /**
     * Make an address absolute against siteBase().
     *
     * A root-relative path ("/forum/x") gets the scheme and host. An address
     * that is already absolute keeps its own host, but gets https when
     * "Force https" is on and the host is this site's.
     *
     * @param   string  $url  Address as Kunena or the document gave it.
     *
     * @return  string
     *
     * @since   1.0.0
     */
    public function absolute(string $url): string
    {
        $url  = html_entity_decode(trim($url), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $base = $this->siteBase();

        if ($url === '') {
            return $base . '/';
        }

        if (preg_match('#^https?://#i', $url)) {
            if ((int) $this->params->get('force_https', 0) === 1) {
                $host = (string) (new Uri($base))->getHost();

                if ($host !== '' && strcasecmp((string) (new Uri($url))->getHost(), $host) === 0) {
                    $url = preg_replace('#^http://#i', 'https://', $url) ?? $url;
                }
            }

            return $url;
        }

        if (str_starts_with($url, '//')) {
            return (str_starts_with($base, 'https') ? 'https:' : 'http:') . $url;
        }

        if (!str_starts_with($url, '/')) {
            $url = rtrim(Uri::root(true), '/') . '/' . $url;
        }

        return $base . $url;
    }

    /**
     * May the current visitor see forum content at all?
     *
     * Kunena checks "Forum offline" and "Registered users only" before any
     * category or topic access, and shows a notice page instead (503/403).
     * isAuthorised('read') does not know about either, so check them first.
     *
     * @return  boolean
     *
     * @since   1.0.0
     */
    public function visitorSeesForum(): bool
    {
        $config = KunenaFactory::getConfig();
        $me     = KunenaUserHelper::getMyself();

        if ((int) $config->boardOffline === 1 && !($me && $me->isAdmin())) {
            return false;
        }

        if ((int) $config->regOnly === 1 && !($me && $me->exists())) {
            return false;
        }

        return true;
    }

    /**
     * Does Kunena hide reply text from the current visitor ("Hide replies for guests")?
     *
     * @return  boolean
     *
     * @since   1.0.0
     */
    public function repliesHiddenFromVisitor(): bool
    {
        $me = KunenaUserHelper::getMyself();

        return (int) KunenaFactory::getConfig()->teaser === 1 && !($me && (int) $me->userid > 0);
    }

    /**
     * A topic the current visitor may read, or null.
     *
     * @param   integer  $topicId  Kunena topic ID.
     *
     * @return  KunenaTopic|null
     *
     * @since   1.0.0
     */
    public function readableTopic(int $topicId): ?KunenaTopic
    {
        if ($topicId < 1 || !$this->visitorSeesForum()) {
            return null;
        }

        $topic = KunenaTopicHelper::get($topicId);

        if (!$topic->exists() || (int) $topic->hold !== 0 || (int) $topic->moved_id !== 0) {
            return null;
        }

        try {
            if (!$topic->isAuthorised('read')) {
                return null;
            }
        } catch (\Throwable $e) {
            return null;
        }

        return $topic;
    }

    /**
     * An area the current visitor may read, or null.
     *
     * @param   integer  $catid  Kunena category ID.
     *
     * @return  KunenaCategory|null
     *
     * @since   1.0.0
     */
    public function readableCategory(int $catid): ?KunenaCategory
    {
        if ($catid < 1 || !$this->visitorSeesForum()) {
            return null;
        }

        $category = KunenaCategoryHelper::get($catid);

        if (!$category->exists() || (int) $category->published !== 1) {
            return null;
        }

        try {
            if (!$category->isAuthorised('read')) {
                return null;
            }
        } catch (\Throwable $e) {
            return null;
        }

        return $category;
    }

    /**
     * The topic's own first-page address, absolute and without a query string.
     *
     * @param   KunenaTopic  $topic  The topic.
     *
     * @return  string
     *
     * @since   1.0.0
     */
    public function topicUrl(KunenaTopic $topic): string
    {
        return $this->absolute($this->pageAddress((string) $topic->getUrl(null, false)));
    }

    /**
     * An area's canonical address: its own address, plus ?start=N after page 1.
     *
     * @param   KunenaCategory  $category    The area.
     * @param   integer         $limitstart  First topic shown (0 on page 1).
     *
     * @return  string
     *
     * @since   1.0.0
     */
    public function categoryUrl(KunenaCategory $category, int $limitstart = 0): string
    {
        $url = $this->absolute($this->pageAddress((string) $category->getUrl(null, false)));

        return $limitstart > 0 ? $url . (str_contains($url, '?') ? '&' : '?') . 'start=' . $limitstart : $url;
    }

    /**
     * The forum index address: the Kunena "home" menu item when it opens on the
     * index (that's the address menus and links use), else the "Index" menu
     * item, else the category list.
     *
     * @return  string
     *
     * @since   1.0.0
     */
    public function indexUrl(): string
    {
        $menu  = Factory::getApplication()->getMenu();
        $home  = null;
        $index = null;

        // With no 'access' filter given, the site menu adds the visitor's view
        // levels itself (an explicit 'access' value is compared loosely).
        foreach ($menu->getItems('component', 'com_kunena') as $item) {
            $view = $item->query['view'] ?? '';

            if ($view === 'home' && $home === null) {
                $home = $item;
            } elseif ($index === null && self::isFullIndex($item->query)) {
                $index = $item;
            }
        }

        // Kunena's own install opens the home item on Recent Topics; then the
        // home address is a different page and can't be the index's canonical.
        if ($home !== null && !$this->homeShowsIndex($home)) {
            $home = null;
        }

        $target = $home ?? $index;
        $url    = $target !== null
            ? \Joomla\CMS\Router\Route::_('index.php?Itemid=' . (int) $target->id, false)
            : KunenaRoute::_('index.php?option=com_kunena&view=category&layout=list', false);

        return $this->absolute($this->pageAddress((string) $url));
    }

    /**
     * Whether Kunena shows the category index at a "home" menu item's address.
     * Same choice as Kunena's HomeController: the item's "Default Page"
     * (defaultmenu), or the index when there is none or it can't be used.
     *
     * @param   object  $home  A com_kunena menu item with view=home.
     *
     * @return  boolean
     *
     * @since   1.0.1
     */
    private function homeShowsIndex(object $home): bool
    {
        $id = (int) ($home->query['defaultmenu'] ?? 0);

        if ($id === 0 || $id === (int) $home->id) {
            return true;
        }

        $item = Factory::getApplication()->getMenu()->getItem($id);

        // A missing, non-Kunena or second home item: Kunena falls back to the index.
        if (!$item || ($item->component ?? '') !== 'com_kunena' || !isset($item->query['view']) || $item->query['view'] === 'home') {
            return true;
        }

        return self::isFullIndex($item->query);
    }

    /**
     * Whether a menu item's query is Kunena's whole category index (not an
     * index limited to some sections with "catid").
     *
     * @param   array  $query  Menu item query.
     *
     * @return  boolean
     *
     * @since   1.0.1
     */
    public static function isFullIndex(array $query): bool
    {
        $catid = $query['catid'] ?? '';
        $catid = \is_array($catid) ? implode(',', array_filter($catid, 'is_scalar')) : (string) $catid;

        return ($query['view'] ?? '') === 'category' && ($query['layout'] ?? '') === 'list'
            && trim($catid, '0, ') === '';
    }

    /**
     * Whether the site uses search engine friendly addresses. Without them a
     * page's address is its query string, so it must not be cut off.
     *
     * @return  boolean
     *
     * @since   1.0.1
     */
    public function sefUrls(): bool
    {
        return (int) Factory::getApplication()->get('sef', 1) === 1;
    }

    /**
     * A page address without its fragment, and without its query string on
     * sites with search engine friendly addresses.
     *
     * @param   string  $url  Address from Kunena's router.
     *
     * @return  string
     *
     * @since   1.0.1
     */
    private function pageAddress(string $url): string
    {
        $url = (string) strtok($url, '#');

        return $this->sefUrls() ? (string) strtok($url, '?') : $url;
    }

    /**
     * DiscussionForumPosting for a topic, following Google's forum guidelines:
     * https://developers.google.com/search/docs/appearance/structured-data/discussion-forum
     *
     * @param   KunenaTopic  $topic  A topic the current visitor may read (see readableTopic()).
     *
     * @return  array|null  The JSON-LD as an array, or null when the first post can't be read.
     *
     * @since   1.0.0
     */
    public function topicJsonLd(KunenaTopic $topic): ?array
    {
        $first = KunenaMessageHelper::get((int) $topic->first_post_id);

        if (!$first->exists() || (int) $first->hold !== 0) {
            return null;
        }

        $url      = $this->topicUrl($topic);
        $textMax  = max(0, (int) $this->params->get('jsonld_text_length', 5000));
        $text     = $this->plainText((string) $first->message, $textMax);
        $headline = BbcodeText::toPlainText((string) $topic->subject, 110);

        $data = [
            '@context'         => 'https://schema.org',
            '@type'            => 'DiscussionForumPosting',
            '@id'              => $url . '#post-' . (int) $first->id,
            'mainEntityOfPage' => $url,
            'url'              => $url,
            'headline'         => $headline,
        ];

        if ($text !== '') {
            $data['text'] = $text;
        }

        $image = $this->postImage($first);

        if ($image !== null) {
            $data['image'] = $image;
        }

        $data['datePublished'] = $this->isoDate((int) $first->time);

        if ((int) $first->modified_time > (int) $first->time) {
            $data['dateModified'] = $this->isoDate((int) $first->modified_time);
        }

        $data['author'] = $this->person($first);

        $category = $topic->getCategory();

        if ($category && $category->exists()) {
            $data['isPartOf'] = [
                '@type' => 'WebPage',
                'name'  => BbcodeText::toPlainText((string) $category->name),
                'url'   => $this->categoryUrl($category),
            ];
        }

        $replies = max(0, (int) $topic->posts - 1);
        $stats   = [[
            '@type'                => 'InteractionCounter',
            'interactionType'      => 'https://schema.org/CommentAction',
            'userInteractionCount' => $replies,
        ]];

        if ((int) $this->params->get('jsonld_views', 1) === 1) {
            $stats[] = [
                '@type'                => 'InteractionCounter',
                'interactionType'      => 'https://schema.org/ViewAction',
                'userInteractionCount' => max(0, (int) $topic->hits),
            ];
        }

        $data['interactionStatistic'] = $stats;

        if ((int) $topic->locked === 1) {
            $data['creativeWorkStatus'] = 'Locked';
        }

        // Kunena shows guests a notice instead of reply text when "Hide replies for guests" is on.
        if ((int) $this->params->get('jsonld_comments', 1) === 1 && !$this->repliesHiddenFromVisitor()) {
            $comments = $this->comments($topic, $url, $textMax);

            if ($comments) {
                $data['comment'] = $comments;
            }
        }

        return $data;
    }

    /**
     * A post's text as a search engine may see it.
     *
     * Like Kunena's own descriptions, e-mail addresses are left out while
     * Joomla's "Content - Email Cloaking" plugin is on: the page hides them from
     * harvesters, so the head and the structured data must not print them.
     *
     * @param   string   $bbcode    Raw Kunena message.
     * @param   integer  $maxChars  Cut to this many characters (0 = no limit).
     * @param   boolean  $keepCode  Keep the text inside [code] blocks.
     *
     * @return  string
     *
     * @since   1.0.0
     */
    public function plainText(string $bbcode, int $maxChars = 0, bool $keepCode = true): string
    {
        if (!PluginHelper::isEnabled('content', 'emailcloak')) {
            return BbcodeText::toPlainText($bbcode, $maxChars, $keepCode);
        }

        // Here for addresses inside BBCode values ([url=mailto:…]); toPlainText()
        // removes the rest once tags and entities are gone. Capped and anchored
        // at the start of a word, so a long post can't make the pattern slow.
        $bbcode = mb_strcut($bbcode, 0, BbcodeText::MAX_INPUT, 'UTF-8');
        $bbcode = preg_replace('/(?<![^\s\[\]=:"\'<>])[^\s@\[\]=:"\'<>]++@[^\s@\[\]"\'<>]++/', ' ', $bbcode) ?? '';

        return BbcodeText::toPlainText($bbcode, $maxChars, $keepCode, true);
    }

    /**
     * JSON for a <script type="application/ld+json"> block.
     *
     * JSON_HEX_TAG and friends are not optional: post text is user input, and
     * a literal "</script>" in it would otherwise end the block early.
     *
     * @param   array  $data  JSON-LD.
     *
     * @return  string
     *
     * @since   1.0.0
     */
    public static function encode(array $data): string
    {
        return (string) json_encode(
            $data,
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
            | JSON_PRETTY_PRINT | JSON_INVALID_UTF8_SUBSTITUTE
        );
    }

    /**
     * The image for a topic: the first picture in the first post, then the
     * first image attached to it, then the "Fallback image" setting.
     *
     * Kunena's e-mail banner and member avatars are never used.
     *
     * @param   KunenaMessage  $first  The topic's first post.
     *
     * @return  string|null
     *
     * @since   1.0.0
     */
    public function postImage(KunenaMessage $first): ?string
    {
        $inline = BbcodeText::firstImage((string) $first->message);

        if ($inline !== null) {
            return $this->absolute($inline);
        }

        $attachment = $this->firstImageAttachment($first);

        if ($attachment !== null) {
            return $attachment;
        }

        return $this->fallbackImage();
    }

    /**
     * The "Fallback image" setting as an absolute address, or null.
     *
     * @return  string|null
     *
     * @since   1.0.0
     */
    public function fallbackImage(): ?string
    {
        $image = trim((string) $this->params->get('fallback_image', ''));

        if ($image === '') {
            return null;
        }

        // Media fields store "images/x.png#joomlaImage://local-images/x.png?width=…".
        $image = (string) strtok($image, '#');

        if ($image === '' || preg_match('#^(?!https?://)[a-z][a-z0-9+.-]*:#i', $image)) {
            return null;
        }

        return $this->absolute($image);
    }

    /**
     * The approved replies, oldest first, as schema.org Comment objects.
     *
     * @param   KunenaTopic  $topic    The topic.
     * @param   string       $url      The topic's canonical address.
     * @param   integer      $textMax  Text length limit.
     *
     * @return  array
     *
     * @since   1.0.0
     */
    private function comments(KunenaTopic $topic, string $url, int $textMax): array
    {
        $max = (int) $this->params->get('jsonld_comments_max', 20);

        if ($max < 1) {
            return [];
        }

        $max      = min($max, 100);
        $messages = KunenaMessageHelper::getMessagesByTopic($topic, 0, $max + 1, 'ASC', 0);
        $comments = [];

        foreach ($messages as $message) {
            if ((int) $message->id === (int) $topic->first_post_id || (int) $message->hold !== 0) {
                continue;
            }

            $text = $this->plainText((string) $message->message, $textMax);

            if ($text === '') {
                continue;
            }

            $comments[] = [
                '@type'         => 'Comment',
                'url'           => $this->messageUrl($message, $url),
                'author'        => $this->person($message),
                'datePublished' => $this->isoDate((int) $message->time),
                'text'          => $text,
            ];

            if (\count($comments) >= $max) {
                break;
            }
        }

        return $comments;
    }

    /**
     * A reply's own address, falling back to the topic address with an anchor.
     *
     * @param   KunenaMessage  $message   The reply.
     * @param   string         $topicUrl  The topic's canonical address.
     *
     * @return  string
     *
     * @since   1.0.0
     */
    private function messageUrl(KunenaMessage $message, string $topicUrl): string
    {
        try {
            $url = (string) $message->getPermaUrl(null, false);

            if ($url !== '') {
                return $this->absolute($url);
            }
        } catch (\Throwable $e) {
            // Fall through to the anchor.
        }

        return $topicUrl . '#' . (int) $message->id;
    }

    /**
     * schema.org Person for a post's author, named the way Kunena shows names.
     *
     * The profile address is added only when the "Author address" setting
     * allows it and the current visitor could open the profile (Kunena's own
     * "guests may see profiles" rule decides that).
     *
     * @param   KunenaMessage  $message  The post.
     *
     * @return  array
     *
     * @since   1.0.0
     */
    private function person(KunenaMessage $message): array
    {
        $person = ['@type' => 'Person'];
        $userId = (int) $message->userid;

        if ($userId > 0) {
            /** @var KunenaUser $user */
            $user = $message->getAuthor();
            $name = trim((string) $user->getName((string) $message->name, false));
        } else {
            $user = null;
            $name = trim((string) $message->name);
        }

        $person['name'] = $name !== '' ? $name : 'Guest';

        if ($user && $this->params->get('author_url', 'auto') !== 'never') {
            try {
                $profile = $user->getURL(false);

                if (\is_string($profile) && $profile !== '') {
                    $person['url'] = $this->absolute($profile);
                }
            } catch (\Throwable $e) {
                // No address is better than a broken page.
            }
        }

        return $person;
    }

    /**
     * The first image attached to the post, when attachments are public.
     *
     * @param   KunenaMessage  $first  The topic's first post.
     *
     * @return  string|null
     *
     * @since   1.0.0
     */
    private function firstImageAttachment(KunenaMessage $first): ?string
    {
        try {
            if ((int) KunenaFactory::getConfig()->attachmentProtection === 1) {
                return null;
            }

            // An inline attachment shows only where its [attachment=ID] tag sits, so
            // one inside a hidden block must not become the image.
            $visible = BbcodeText::withoutHidden((string) $first->message);

            foreach (KunenaAttachmentHelper::getByMessage((int) $first->id) as $attachment) {
                if ((int) $attachment->inline === 1
                    && !preg_match('#\[attachment=' . (int) $attachment->id . '(?![0-9])#i', $visible)) {
                    continue;
                }

                if ($attachment->isImage() && $attachment->isAuthorised('read')) {
                    $url = (string) $attachment->getUrl(false, false, false);

                    if ($url !== '') {
                        return $this->absolute($url);
                    }
                }
            }
        } catch (\Throwable $e) {
            return null;
        }

        return null;
    }

    /**
     * ISO 8601 date from a Kunena Unix timestamp.
     *
     * @param   integer  $time  Unix time.
     *
     * @return  string
     *
     * @since   1.0.0
     */
    private function isoDate(int $time): string
    {
        return Factory::getDate($time)->toISO8601();
    }
}
