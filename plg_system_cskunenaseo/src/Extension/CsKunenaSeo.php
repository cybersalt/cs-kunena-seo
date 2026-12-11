<?php

/**
 * @package     Cybersalt.Plugin
 * @subpackage  System.CsKunenaSeo
 *
 * @copyright   (C) 2026 Cybersalt. All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Cybersalt\Plugin\System\CsKunenaSeo\Extension;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Cybersalt\Plugin\System\CsKunenaSeo\Helper\BbcodeText;
use Cybersalt\Plugin\System\CsKunenaSeo\Helper\KunenaSeoBuilder;
use Joomla\CMS\Document\HtmlDocument;
use Joomla\CMS\Log\Log;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Database\DatabaseAwareTrait;
use Joomla\Event\Event;
use Joomla\Event\SubscriberInterface;

/**
 * CS Kunena SEO: fixes what Kunena tells search engines about forum pages.
 *
 * Runs once per Kunena page at onAfterDispatch: Kunena has built the page by
 * then, and SEO extensions such as 4SEO only read the page's canonical and
 * description later (onBeforeCompileHead), so they see the corrected values.
 *
 *  - Canonical: Kunena's root-relative canonical becomes a full address; area
 *    pages and the forum index, which Kunena leaves without one, get one.
 *  - Structured data: Kunena's DiscussionForumPosting (no post text, the
 *    e-mail banner as image, the LAST poster as author, an invalid counter) is
 *    replaced by one that follows Google's forum guidelines, replies included.
 *  - Descriptions: BBCode is taken out of meta, Open Graph and Twitter
 *    descriptions; the e-mail banner stops being the share image.
 *
 * Any error leaves the page exactly as Kunena made it.
 *
 * @since  1.0.0
 */
final class CsKunenaSeo extends CMSPlugin implements SubscriberInterface
{
    use DatabaseAwareTrait;

    /**
     * Load the language file on instantiation.
     *
     * @var    boolean
     * @since  1.0.0
     */
    protected $autoloadLanguage = true;

    /**
     * Returns the events this plugin listens to.
     *
     * @return  array
     *
     * @since   1.0.0
     */
    public static function getSubscribedEvents(): array
    {
        return ['onAfterDispatch' => 'onAfterDispatch'];
    }

    /**
     * Correct the current Kunena page's head.
     *
     * @param   Event  $event  The event.
     *
     * @return  void
     *
     * @since   1.0.0
     */
    public function onAfterDispatch(Event $event): void
    {
        $app = $this->getApplication();

        if (!$app->isClient('site')) {
            return;
        }

        $input = $app->getInput();

        if ($input->getCmd('option') !== 'com_kunena') {
            return;
        }

        $doc = $app->getDocument();

        if (!$doc instanceof HtmlDocument || !KunenaSeoBuilder::kunenaAvailable()) {
            return;
        }

        try {
            $this->fixPage($doc, new KunenaSeoBuilder($this->params));
        } catch (\Throwable $e) {
            // Never break a forum page over SEO. Leave Kunena's own head in place.
            Log::add('CS Kunena SEO: ' . $e->getMessage(), Log::WARNING, 'cskunenaseo');
        }
    }

    /**
     * Apply each fix for the kind of Kunena page this is.
     *
     * @param   HtmlDocument      $doc      The page.
     * @param   KunenaSeoBuilder  $builder  Address and markup builder.
     *
     * @return  void
     *
     * @since   1.0.0
     */
    private function fixPage(HtmlDocument $doc, KunenaSeoBuilder $builder): void
    {
        // Kunena answers 403/404/503 with a notice page (members only, offline,
        // no access). Such a page gets nothing added.
        foreach ($this->getApplication()->getHeaders() as $header) {
            if (strtolower((string) $header['name']) === 'status' && (int) $header['value'] !== 200) {
                return;
            }
        }

        if (!$builder->visitorSeesForum()) {
            return;
        }

        $input  = $this->getApplication()->getInput();
        $view   = $input->getCmd('view');
        $layout = $input->getCmd('layout', 'default');

        if ($view === 'topic' && \in_array($layout, ['', 'default'], true)) {
            $this->fixTopic($doc, $builder, $input->getInt('id'));
        } elseif ($view === 'category' && \in_array($layout, ['', 'default'], true) && $input->getInt('catid') > 0) {
            $this->fixCategory($doc, $builder, $input->getInt('catid'), max(0, $input->getInt('limitstart')));
        } elseif ($view === 'home' || ($view === 'category' && $layout === 'list')) {
            $this->fixIndex($doc, $builder);
        }

        // On every Kunena page, including the ones above.
        if ((int) $this->params->get('canonical_absolute', 1) === 1) {
            $this->absolutizeCanonicals($doc, $builder);
        }

        if ((int) $this->params->get('fix_descriptions', 1) === 1) {
            $this->cleanDescriptions($doc, null);
        }
    }

    /**
     * Topic page: structured data, share image and share address.
     *
     * Kunena's own topic canonical is already right (the first page's address
     * from every variant), so only absolutizeCanonicals() touches it.
     *
     * @param   HtmlDocument      $doc      The page.
     * @param   KunenaSeoBuilder  $builder  Address and markup builder.
     * @param   integer           $topicId  Topic ID from the request.
     *
     * @return  void
     *
     * @since   1.0.0
     */
    private function fixTopic(HtmlDocument $doc, KunenaSeoBuilder $builder, int $topicId): void
    {
        $topic = $builder->readableTopic($topicId);

        if ($topic === null) {
            return;
        }

        $data = null;

        if ($this->params->get('jsonld_mode', 'replace') === 'replace') {
            $data = $builder->topicJsonLd($topic);

            if ($data !== null) {
                $this->removeKunenaPosting($doc);
                $doc->addScriptDeclaration(KunenaSeoBuilder::encode($data), 'application/ld+json');
            }
        }

        if ((int) $this->params->get('fix_social', 1) === 1) {
            $image = $data['image'] ?? null;

            if ($image === null) {
                $first = \Kunena\Forum\Libraries\Forum\Message\KunenaMessageHelper::get((int) $topic->first_post_id);
                $image = $first->exists() && (int) $first->hold === 0 ? $builder->postImage($first) : $builder->fallbackImage();
            }

            $this->fixShareImage($doc, $image);
            $this->setShareUrl($doc, $this->pageCanonical($doc, $builder) ?? $builder->topicUrl($topic));
        }
    }

    /**
     * Area page: canonical, description and share tags.
     *
     * @param   HtmlDocument      $doc         The page.
     * @param   KunenaSeoBuilder  $builder     Address and markup builder.
     * @param   integer           $catid       Area ID from the request.
     * @param   integer           $limitstart  First topic shown.
     *
     * @return  void
     *
     * @since   1.0.0
     */
    private function fixCategory(HtmlDocument $doc, KunenaSeoBuilder $builder, int $catid, int $limitstart): void
    {
        $category = $builder->readableCategory($catid);

        if ($category === null) {
            return;
        }

        $url = $builder->categoryUrl($category, $limitstart);

        if ((int) $this->params->get('canonical_category', 1) === 1) {
            $this->setCanonicalIfMissing($doc, $url);
        }

        if ((int) $this->params->get('fix_descriptions', 1) === 1) {
            $this->cleanDescriptions($doc, (string) $category->description);
        }

        if ((int) $this->params->get('fix_social', 1) === 1) {
            $this->fixShareImage($doc, $builder->fallbackImage());
            $this->setShareUrl($doc, $this->pageCanonical($doc, $builder) ?? $url);
        }
    }

    /**
     * Forum index: canonical to the forum's home address.
     *
     * @param   HtmlDocument      $doc      The page.
     * @param   KunenaSeoBuilder  $builder  Address and markup builder.
     *
     * @return  void
     *
     * @since   1.0.0
     */
    private function fixIndex(HtmlDocument $doc, KunenaSeoBuilder $builder): void
    {
        $url = $builder->indexUrl();

        if ((int) $this->params->get('canonical_index', 1) === 1) {
            $this->setCanonicalIfMissing($doc, $url);
        }

        if ((int) $this->params->get('fix_social', 1) === 1) {
            $this->fixShareImage($doc, $builder->fallbackImage());
            $this->setShareUrl($doc, $this->pageCanonical($doc, $builder) ?? $url);
        }
    }

    /**
     * Add a canonical when the page has none, or replace it when "Replace an
     * existing canonical" is on.
     *
     * @param   HtmlDocument  $doc  The page.
     * @param   string        $url  Absolute address.
     *
     * @return  void
     *
     * @since   1.0.0
     */
    private function setCanonicalIfMissing(HtmlDocument $doc, string $url): void
    {
        $existing = $this->canonicalKeys($doc);

        if ($existing && (int) $this->params->get('canonical_replace', 0) !== 1) {
            return;
        }

        foreach ($existing as $key) {
            unset($doc->_links[$key]);
        }

        $doc->addHeadLink(htmlspecialchars($url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'), 'canonical');
    }

    /**
     * Rewrite every root-relative canonical on the page to a full address,
     * keeping its place among the other head links.
     *
     * @param   HtmlDocument      $doc      The page.
     * @param   KunenaSeoBuilder  $builder  Address builder.
     *
     * @return  void
     *
     * @since   1.0.0
     */
    private function absolutizeCanonicals(HtmlDocument $doc, KunenaSeoBuilder $builder): void
    {
        if (!$this->canonicalKeys($doc)) {
            return;
        }

        $links = [];

        foreach ($doc->_links as $href => $attribs) {
            if (\is_array($attribs) && ($attribs['relation'] ?? '') === 'canonical') {
                $href = htmlspecialchars($builder->absolute((string) $href), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            }

            $links[$href] = $attribs;
        }

        $doc->_links = $links;
    }

    /**
     * The page's canonical as a plain absolute address, or null.
     *
     * @param   HtmlDocument      $doc      The page.
     * @param   KunenaSeoBuilder  $builder  Address builder.
     *
     * @return  string|null
     *
     * @since   1.0.0
     */
    private function pageCanonical(HtmlDocument $doc, KunenaSeoBuilder $builder): ?string
    {
        $keys = $this->canonicalKeys($doc);

        return $keys ? $builder->absolute((string) $keys[0]) : null;
    }

    /**
     * Keys of $doc->_links that are canonical links.
     *
     * @param   HtmlDocument  $doc  The page.
     *
     * @return  array
     *
     * @since   1.0.0
     */
    private function canonicalKeys(HtmlDocument $doc): array
    {
        $keys = [];

        foreach ($doc->_links as $href => $attribs) {
            if (\is_array($attribs) && ($attribs['relation'] ?? '') === 'canonical') {
                $keys[] = $href;
            }
        }

        return $keys;
    }

    /**
     * Take Kunena's DiscussionForumPosting block out of the page. Other JSON-LD
     * blocks (breadcrumbs, Joomla's schema.org plugin) stay.
     *
     * @param   HtmlDocument  $doc  The page.
     *
     * @return  void
     *
     * @since   1.0.0
     */
    private function removeKunenaPosting(HtmlDocument $doc): void
    {
        $blocks = $doc->_script['application/ld+json'] ?? null;

        if (!\is_array($blocks)) {
            return;
        }

        foreach ($blocks as $key => $json) {
            $decoded = json_decode((string) $json, true);

            if (\is_array($decoded) && ($decoded['@type'] ?? '') === 'DiscussionForumPosting') {
                unset($doc->_script['application/ld+json'][$key]);
            }
        }
    }

    /**
     * Swap Kunena's e-mail banner, or an avatar, as the share image.
     *
     * @param   HtmlDocument  $doc    The page.
     * @param   string|null   $image  Better image, absolute, or null for none.
     *
     * @return  void
     *
     * @since   1.0.0
     */
    private function fixShareImage(HtmlDocument $doc, ?string $image): void
    {
        foreach (['og:image' => 'property', 'twitter:image' => 'property'] as $name => $attribute) {
            $current = (string) $doc->getMetaData($name, $attribute);

            if ($current !== '' && !str_contains($current, KunenaSeoBuilder::KUNENA_BANNER)
                && !str_contains($current, '/media/kunena/avatars/')) {
                continue;
            }

            if ($image !== null) {
                $doc->setMetaData($name, $image, $attribute);
            } elseif ($current !== '') {
                // Better no share image than an e-mail banner on every post.
                $doc->setMetaData($name, '', $attribute);
            }
        }
    }

    /**
     * og:url = the canonical, not whichever variant of the address was asked for.
     *
     * @param   HtmlDocument  $doc  The page.
     * @param   string        $url  Absolute canonical address.
     *
     * @return  void
     *
     * @since   1.0.0
     */
    private function setShareUrl(HtmlDocument $doc, string $url): void
    {
        if ((string) $doc->getMetaData('og:url', 'property') !== '') {
            $doc->setMetaData('og:url', $url, 'property');
        }
    }

    /**
     * Take BBCode out of the meta, Open Graph and Twitter descriptions.
     *
     * On an area page Kunena cuts the raw description at 140 bytes, often in
     * the middle of a [url=…] tag, so the clean text is rebuilt from the full
     * description instead of repairing the cut one.
     *
     * @param   HtmlDocument  $doc     The page.
     * @param   string|null   $source  Full BBCode the descriptions came from, when known.
     *
     * @return  void
     *
     * @since   1.0.0
     */
    private function cleanDescriptions(HtmlDocument $doc, ?string $source): void
    {
        $length = max(50, min(320, (int) $this->params->get('description_length', 160)));
        $clean  = $source !== null ? BbcodeText::toPlainText($source, $length, false) : null;
        $start  = $source !== null ? mb_substr(trim($source), 0, 20, 'UTF-8') : '';

        $fix = function (string $current) use ($clean, $length, $start): ?string {
            if ($current === '' || !BbcodeText::hasBbcode($current)) {
                return null;
            }

            // Rebuild from the full area description only when that is where this
            // text came from (not a menu item's own meta description).
            if ($clean !== null && $clean !== '' && $start !== '' && str_starts_with(trim($current), $start)) {
                return $clean;
            }

            return BbcodeText::toPlainText(preg_replace('#\.\.\.\s*$#', '', $current) ?? $current, $length, false);
        };

        if (($new = $fix((string) $doc->getDescription())) !== null) {
            $doc->setDescription($new);
        }

        foreach (['og:description' => 'property', 'twitter:description' => 'name'] as $name => $attribute) {
            if (($new = $fix((string) $doc->getMetaData($name, $attribute))) !== null) {
                $doc->setMetaData($name, $new, $attribute);
            }
        }
    }
}
