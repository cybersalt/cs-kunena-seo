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

/**
 * Turns Kunena BBCode into plain text a search engine may see.
 *
 * Works on the raw text Kunena stores, so it needs no Kunena class and can be
 * tested on its own. Kunena's own KunenaParser::stripBBCode() is not used: it
 * drops the text inside [color] and [url] tags, and it relies on the content
 * plugins having run first.
 *
 * Privacy rule: anything Kunena hides from a guest ([confidential], [hide],
 * [spoiler], [private]) is removed WITH its content, and so is an opening
 * hidden tag that is never closed (everything after it is dropped), so a
 * malformed post can't leak what it meant to hide.
 *
 * @since  1.0.0
 */
final class BbcodeText
{
    /**
     * Tags whose content a guest never sees, or that hold no readable text.
     *
     * @var    string[]
     * @since  1.0.0
     */
    private const DROP_WITH_CONTENT = [
        'confidential', 'hide', 'spoiler', 'private', 'attachment', 'video', 'img', 'image',
        'article', 'tweet', 'instagram', 'soundcloud', 'ebay', 'map', 'email', 'quote',
    ];

    /**
     * Tags that hide content from guests. An unclosed one cuts the rest of the text.
     *
     * @var    string[]
     * @since  1.0.0
     */
    private const HIDDEN = ['confidential', 'hide', 'spoiler', 'private'];

    /**
     * Plain text from BBCode.
     *
     * @param   string   $bbcode    Raw Kunena message or description.
     * @param   integer  $maxChars  Cut to this many characters on a word boundary (0 = no limit).
     * @param   boolean  $keepCode  Keep the text inside [code] blocks.
     *
     * @return  string
     *
     * @since   1.0.0
     */
    public static function toPlainText(string $bbcode, int $maxChars = 0, bool $keepCode = true): string
    {
        $text = self::dropHidden($bbcode);

        $drop = self::DROP_WITH_CONTENT;

        if (!$keepCode) {
            $drop[] = 'code';
        }

        foreach ($drop as $tag) {
            $text = self::dropTag($text, $tag);
        }

        // [url=https://x]words[/url] keeps the words; [url]https://x[/url] keeps the address.
        $text = preg_replace('#\[url=[^\]]*\](.*?)\[/url\]#is', '$1', $text) ?? $text;
        $text = preg_replace('#\[url\](.*?)\[/url\]#is', '$1', $text) ?? $text;

        // List items and table cells become separate words, not run-together ones.
        $text = preg_replace('#\[(?:\*|li|tr|td|th|br|hr)\]#i', ' ', $text) ?? $text;

        // Every other tag goes, its content stays.
        $text = preg_replace('#\[/?[a-z][a-z0-9]*(?:[= ][^\]\[]*)?\]#i', '', $text) ?? $text;

        // A tag cut in half (Kunena trims category descriptions by bytes) ends the text.
        $text = preg_replace('#\[[a-z/][^\]]*$#i', '', $text) ?? $text;

        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = strip_tags($text);
        $text = trim(preg_replace('/\s+/u', ' ', $text) ?? $text);

        return $maxChars > 0 ? self::cut($text, $maxChars) : $text;
    }

    /**
     * The first image a guest can see in a post, as written in the post.
     *
     * @param   string  $bbcode  Raw Kunena message.
     *
     * @return  string|null  An http(s) address, a root-relative path, or null.
     *
     * @since   1.0.0
     */
    public static function firstImage(string $bbcode): ?string
    {
        $text = self::dropHidden($bbcode);

        if (!preg_match('#\[img(?:[= ][^\]]*)?\]\s*((?:https?://|/)[^\s\[\]"\'<>]+)\s*\[/img\]#i', $text, $m)) {
            return null;
        }

        // [img] with a protocol-relative or javascript-ish address is not an image we can trust.
        if (str_starts_with($m[1], '//')) {
            return null;
        }

        return $m[1];
    }

    /**
     * Cut text to a length on a word boundary, adding an ellipsis.
     *
     * @param   string   $text      Plain text.
     * @param   integer  $maxChars  Maximum length including the ellipsis.
     *
     * @return  string
     *
     * @since   1.0.0
     */
    public static function cut(string $text, int $maxChars): string
    {
        if ($maxChars < 2 || mb_strlen($text, 'UTF-8') <= $maxChars) {
            return $text;
        }

        $cut   = mb_substr($text, 0, $maxChars - 1, 'UTF-8');
        $space = mb_strrpos($cut, ' ', 0, 'UTF-8');

        if ($space !== false && $space > $maxChars * 0.6) {
            $cut = mb_substr($cut, 0, $space, 'UTF-8');
        }

        return rtrim($cut, " \t\n\r\0\x0B,;:-–—") . '…';
    }

    /**
     * Remove every hidden block with its content; an unclosed one cuts the rest.
     *
     * @param   string  $text  Raw BBCode.
     *
     * @return  string
     *
     * @since   1.0.0
     */
    private static function dropHidden(string $text): string
    {
        foreach (self::HIDDEN as $tag) {
            $text = self::dropTag($text, $tag);

            // Whatever opening tag is left was never closed (or the regex above
            // gave up on a huge post): cut from it. A plain string search, so this
            // safety net can't fail the way a regex can.
            $offset = 0;

            while (($pos = stripos($text, '[' . $tag, $offset)) !== false) {
                $next = substr($text, $pos + \strlen($tag) + 1, 1);

                if ($next === ']' || $next === '=' || $next === ' ') {
                    $text = substr($text, 0, $pos);
                    break;
                }

                $offset = $pos + 1;
            }
        }

        return $text;
    }

    /**
     * Remove [tag]...[/tag] blocks, innermost first, so nested ones go too.
     *
     * @param   string  $text  BBCode.
     * @param   string  $tag   Tag name.
     *
     * @return  string
     *
     * @since   1.0.0
     */
    private static function dropTag(string $text, string $tag): string
    {
        $pattern = '#\[' . preg_quote($tag, '#') . '(?:[= ][^\]]*)?\](?:(?!\[' . preg_quote($tag, '#') . '[= \]]).)*?\[/' . preg_quote($tag, '#') . '\]#is';

        for ($i = 0; $i < 20; $i++) {
            $next = preg_replace($pattern, ' ', $text);

            if ($next === null || $next === $text) {
                break;
            }

            $text = $next;
        }

        return $text;
    }
}
