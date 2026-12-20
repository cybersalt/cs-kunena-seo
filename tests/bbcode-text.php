<?php

/**
 * Plain-PHP checks for BbcodeText (no Joomla needed): php tests/bbcode-text.php
 * Exits 1 on the first failure.
 *
 * @copyright   (C) 2026 Cybersalt. All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

const _JEXEC = 1;

require __DIR__ . '/../plg_system_cskunenaseo/src/Helper/BbcodeText.php';

use Cybersalt\Plugin\System\CsKunenaSeo\Helper\BbcodeText;

$failures = 0;

$check = static function (string $label, $actual, $expected) use (&$failures): void {
    if ($actual === $expected) {
        echo "ok   $label\n";

        return;
    }

    $failures++;
    echo "FAIL $label\n     expected: " . var_export($expected, true) . "\n     actual:   " . var_export($actual, true) . "\n";
};

$t = [BbcodeText::class, 'toPlainText'];

// Hidden content never comes through.
$check('confidential removed', $t('a [confidential]key ABC[/confidential] b'), 'a b');
$check('hide removed', $t('a [hide]members tip[/hide] b'), 'a b');
$check('spoiler removed', $t('a [spoiler=Ending]twist[/spoiler] b'), 'a b');
$check('nested hidden removed', $t('a [hide]x [hide]y[/hide] z[/hide] b'), 'a b');
$check('unclosed hide cuts the rest', $t('visible [hide]secret that never closes'), 'visible');
$check('unclosed confidential cuts the rest', $t('ok [CONFIDENTIAL]pw 123'), 'ok');
$check('quote dropped', $t('[quote="bob"]old words[/quote] new words'), 'new words');

// Regex engine giving up (huge post) must still not leak hidden text.
$limit = ini_get('pcre.backtrack_limit');
ini_set('pcre.backtrack_limit', '5');
$check('hidden cut even when regex fails', $t('safe [hide]' . str_repeat('secret ', 50) . '[/hide] after'), 'safe');
ini_set('pcre.backtrack_limit', $limit);

// Tag names end where Kunena's lexer ends them (any non-alphanumeric).
$check('tab after hidden tag name', $t("a [confidential\t]secret[/confidential] b"), 'a b');
$check('quote after hidden tag name', $t('a [hide"x"]secret[/hide] b'), 'a b');
$check('unclosed hide with tab', $t("ok [hide\tsecret"), 'ok');
$check('hide at the very end', $t('ok [hide'), 'ok');
$check('hidden-looking word is not a tag', $t('read [hidden] notes'), 'read [hidden] notes');
$check('image inside tab-hide ignored', BbcodeText::firstImage("[hide\t][img]https://x.test/s.png[/img][/hide]"), null);

// Prose in brackets and "<" survive.
$check('[Solved] kept', $t('[Solved] It works'), '[Solved] It works');
$check('less-than kept', $t('if a < b then'), 'if a < b then');
$check('hasBbcode real tag', BbcodeText::hasBbcode('see [url=https://x]x[/url]'), true);
$check('hasBbcode half tag', BbcodeText::hasBbcode('Product page [url=https://www.energ'), true);
$check('hasBbcode prose', BbcodeText::hasBbcode('[Solved] Engage menu'), false);
$check('withoutHidden keeps the rest', BbcodeText::withoutHidden('a [attachment=5]x.png[/attachment] [hide]h[/hide] b'), 'a [attachment=5]x.png[/attachment]   b');

// Formatting goes, words stay.
$check('url with text', $t('see [url=https://x.test/a]the docs[/url] now'), 'see the docs now');
$check('bare url', $t('[url]https://x.test/a[/url]'), 'https://x.test/a');
$check('bold and colour keep text', $t('[b]bold[/b] [color=red]red[/color]'), 'bold red');
$check('list items separate', $t('[list][*]one[*]two[/list]'), 'one two');
$check('img dropped from text', $t('pic [img]https://x.test/a.png[/img] end'), 'pic end');
$check('half tag at the end goes', $t('Product page [url=https://www.energ'), 'Product page');
$check('html entities decoded', $t('Tom &amp; Jerry'), 'Tom & Jerry');
$check('html stripped', $t('a <script>b</script> c'), 'a b c');
$check('code kept by default', $t('[code]x = 1[/code]'), 'x = 1');
$check('code dropped on request', $t('a [code]x = 1[/code] b', 0, false), 'a b');
$check('square brackets in prose kept', $t('Use 1 [2] 3'), 'Use 1 [2] 3');

// Cutting.
$check('cut on a word', $t('one two three four five', 14), 'one two three…');
$check('short text untouched', $t('short', 10), 'short');
$check('multibyte cut', BbcodeText::cut('ééééé ééééé', 8), 'ééééé…');

// Images.
$check('first image', BbcodeText::firstImage('x [img]https://x.test/a.png[/img] [img]https://x.test/b.png[/img]'), 'https://x.test/a.png');
$check('img with size', BbcodeText::firstImage('[img size=300]https://x.test/a.png[/img]'), 'https://x.test/a.png');
$check('image inside hide ignored', BbcodeText::firstImage('[hide][img]https://x.test/s.png[/img][/hide]'), null);
$check('javascript image refused', BbcodeText::firstImage('[img]javascript:alert(1)[/img]'), null);
$check('protocol-relative refused', BbcodeText::firstImage('[img]//evil.test/a.png[/img]'), null);
$check('root-relative allowed', BbcodeText::firstImage('[img]/images/a.png[/img]'), '/images/a.png');
$check('no image', BbcodeText::firstImage('nothing here'), null);

// E-mail addresses (the e-mail cloaking case: KunenaSeoBuilder::plainText() passes true).
$check('email dropped', $t('Write to sales@example.com today', 0, true, true), 'Write to today');
$check('email split by bbcode', $t('mail joe[b][/b]@example.com now', 0, true, true), 'mail now');
$check('email as entity', $t('mail joe&#64;example.com now', 0, true, true), 'mail now');
$check('email at ip', $t('mail joe@192.168.1.10 now', 0, true, true), 'mail now');
$check('email localhost', $t('mail joe@localhost now', 0, true, true), 'mail now');
$check('email idn', $t('mail joe@例え.テスト now', 0, true, true), 'mail now');
$check('mailto link keeps words', $t('[url=mailto:a@b.co]Mail us[/url] please', 0, true, true), 'Mail us please');
$check('emails kept when off', $t('Write to sales@example.com', 0), 'Write to sales@example.com');

// Long input without an address stays fast even with PCRE JIT off.
ini_set('pcre.jit', '0');
$long  = str_repeat('a.', 100000);
$start = microtime(true);
$t($long . ' x@b.' . str_repeat('b.', 50000), 160, true, true);
$check('long input under 1 s without JIT', microtime(true) - $start < 1.0, true);

echo $failures ? "\n$failures failed\n" : "\nall passed\n";
exit($failures ? 1 : 0);
