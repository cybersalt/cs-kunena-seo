<?php

/**
 * @package     Cybersalt.Plugin
 * @subpackage  System.CsKunenaSeo
 *
 * @copyright   (C) 2026 Cybersalt. All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Cybersalt\Plugin\System\CsKunenaSeo\Field;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Form\FormField;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;

/**
 * Renders a Cybersalt brand element inside a plugin-settings fieldset.
 *
 * Ported from cs-article-actions, which took it (via cs-smart-pagenav) from cs-articles-module-maxxed
 * v1.3.0 (the reference implementation for this pattern). Two variants:
 *
 *  - `variant="page-info-logo"`: emits no visible row; injects a small script
 *    that prepends the extension logo to Joomla's plugin-manager `<h2>` heading.
 *    Use on the first fieldset, where Joomla already renders the plugin name.
 *  - default: a full brand-header card (logo + name + per-tab subtitle). Use on
 *    later fieldsets, which get no Joomla-rendered info block of their own.
 *
 * @since  1.0.0
 */
final class BrandheaderField extends FormField
{
    /**
     * The form field type.
     *
     * @var    string
     * @since  1.0.0
     */
    protected $type = 'Brandheader';

    /**
     * Render the whole field row.
     *
     * @param   array  $options  Rendering options.
     *
     * @return  string
     *
     * @since   1.0.0
     */
    public function renderField($options = [])
    {
        if ($this->hidden) {
            return '';
        }

        if ((string) ($this->element['variant'] ?? '') === 'page-info-logo') {
            return $this->renderPageInfoLogoInjection();
        }

        return $this->renderFullBrandHeader();
    }

    /**
     * No input control: this field is presentation only.
     *
     * @return  string
     *
     * @since   1.0.0
     */
    protected function getInput()
    {
        return '';
    }

    /**
     * Build the media URL for one of the shipped logo files.
     *
     * @param   string  $file  File name inside the plugin's media folder.
     *
     * @return  string
     *
     * @since   1.0.0
     */
    private function mediaUrl(string $file): string
    {
        return htmlspecialchars(
            Uri::root() . 'media/plg_system_cskunenaseo/' . $file,
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        );
    }

    /**
     * Inject the extension logo into Joomla's plugin-manager heading.
     *
     * Idempotent via a `data-cs-logo-injected` flag so a re-render is harmless.
     *
     * @return  string
     *
     * @since   1.0.0
     */
    private function renderPageInfoLogoInjection(): string
    {
        $logoUrl = $this->mediaUrl('logo.svg');

        return <<<HTML
<style>
.cs-page-info-logo {
    height: 44px;
    width: 44px;
    flex: 0 0 44px;
    margin-right: 0.75rem;
}
/* The cobalt artwork loses contrast on Atum's dark surface, so give it a
 * white disc. Padding sits outside the 44px image via content-box so the
 * disc reads as larger than the logo. */
html[data-bs-theme="dark"] .cs-page-info-logo,
html[data-color-scheme="dark"] .cs-page-info-logo {
    background-color: #fff;
    border-radius: 50%;
    padding: 6px;
    box-sizing: content-box;
}
</style>
<div class="cs-brandheader-injection" style="display:none;" aria-hidden="true">
<script>
(function () {
    var logoUrl = "{$logoUrl}";

    var run = function () {
        var h2 = document.querySelector('.main-card .col-lg-9 > h2, .col-lg-9 > h2');

        if (!h2 || h2.dataset.csLogoInjected) {
            return;
        }

        var img = document.createElement('img');
        img.src = logoUrl;
        img.alt = '';
        img.className = 'cs-page-info-logo';

        h2.style.display = 'flex';
        h2.style.alignItems = 'center';
        h2.insertBefore(img, h2.firstChild);
        h2.dataset.csLogoInjected = '1';
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', run);
    } else {
        run();
    }
})();
</script>
</div>
HTML;
    }

    /**
     * Render the full branded header card.
     *
     * @return  string
     *
     * @since   1.0.0
     */
    private function renderFullBrandHeader(): string
    {
        $logoUrl = $this->mediaUrl('logo.svg');

        $title = htmlspecialchars(
            Text::_('PLG_SYSTEM_CSKUNENASEO'),
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        );

        $subtitleKey = (string) ($this->element['subtitle'] ?? '');
        $subtitle    = $subtitleKey !== ''
            ? htmlspecialchars(Text::_($subtitleKey), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
           : '';

        $subtitleHtml = $subtitle !== '' ? '<small>' . $subtitle . '</small>' : '';

        return <<<HTML
<style>
/* Layout only: text colours inherit from Joomla so the header looks native in
 * both light and dark Atum. Only the card surface swaps, so the header groups
 * itself visually without hard-coding brand colours into the admin chrome. */
.cs-plugin-tab-header {
    --cs-tab-header-bg: #fff;
    --cs-tab-header-border: rgba(0, 0, 0, 0.1);
    --cs-tab-header-subtitle: rgba(0, 0, 0, 0.6);
    display: flex;
    align-items: center;
    gap: 1rem;
    margin: 0 0 1.5rem;
    padding: 0.75rem 1rem;
    border: 1px solid var(--cs-tab-header-border);
    border-radius: 0.375rem;
    background-color: var(--cs-tab-header-bg);
}
html[data-bs-theme="dark"] .cs-plugin-tab-header,
html[data-color-scheme="dark"] .cs-plugin-tab-header {
    --cs-tab-header-bg: #1f2937;
    --cs-tab-header-border: rgba(255, 255, 255, 0.1);
    --cs-tab-header-subtitle: rgba(255, 255, 255, 0.6);
}
.cs-plugin-tab-header img {
    height: 48px;
    width: 48px;
    flex: 0 0 48px;
}
html[data-bs-theme="dark"] .cs-plugin-tab-header img,
html[data-color-scheme="dark"] .cs-plugin-tab-header img {
    background-color: #fff;
    border-radius: 50%;
    padding: 6px;
    box-sizing: content-box;
}
.cs-plugin-tab-header-text h4 {
    margin: 0;
    font-size: 1.15rem;
    line-height: 1.2;
    color: inherit;
}
.cs-plugin-tab-header-text small {
    display: block;
    margin-top: 0.15rem;
    color: var(--cs-tab-header-subtitle);
    font-size: 0.85rem;
}
</style>
<div class="cs-plugin-tab-header">
    <img src="{$logoUrl}" alt="" />
    <div class="cs-plugin-tab-header-text">
        <h4>{$title}</h4>
        {$subtitleHtml}
    </div>
</div>
HTML;
    }
}
