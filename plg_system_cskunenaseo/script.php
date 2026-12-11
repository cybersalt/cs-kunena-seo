<?php

/**
 * @package     Cybersalt.Plugin
 * @subpackage  System.CsKunenaSeo
 *
 * @copyright   (C) 2026 Cybersalt. All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Installer\InstallerAdapter;
use Joomla\CMS\Installer\InstallerScriptInterface;
use Joomla\CMS\Language\Text;
use Joomla\Database\DatabaseInterface;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;

return new class () implements ServiceProviderInterface {
    /**
     * Registers the installer script with the DI container.
     *
     * @param   Container  $container  The DI container.
     *
     * @return  void
     */
    public function register(Container $container): void
    {
        $container->set(
            InstallerScriptInterface::class,
            new class () implements InstallerScriptInterface {
                /**
                 * Minimum supported Joomla version.
                 *
                 * @var  string
                 */
                private string $minimumJoomla = '5.0.0';

                /**
                 * Minimum supported PHP version.
                 *
                 * @var  string
                 */
                private string $minimumPhp = '8.1.0';

                /**
                 * Runs on install. Nothing to do beyond the shared postflight work.
                 *
                 * @param   InstallerAdapter  $parent  The installer adapter.
                 *
                 * @return  boolean
                 */
                public function install(InstallerAdapter $parent): bool
                {
                    return true;
                }

                /**
                 * Runs on update. Nothing to do beyond the shared postflight work.
                 *
                 * @param   InstallerAdapter  $parent  The installer adapter.
                 *
                 * @return  boolean
                 */
                public function update(InstallerAdapter $parent): bool
                {
                    return true;
                }

                /**
                 * Runs on uninstall. The plugin keeps no data of its own.
                 *
                 * @param   InstallerAdapter  $parent  The installer adapter.
                 *
                 * @return  boolean
                 */
                public function uninstall(InstallerAdapter $parent): bool
                {
                    return true;
                }

                /**
                 * Refuse to install on an unsupported PHP or Joomla version.
                 *
                 * @param   string            $type    Install type: install, update, uninstall, discover_install.
                 * @param   InstallerAdapter  $parent  The installer adapter.
                 *
                 * @return  boolean  False aborts the installation.
                 */
                public function preflight(string $type, InstallerAdapter $parent): bool
                {
                    if ($type === 'uninstall') {
                        return true;
                    }

                    // Load the strings from the package being installed, not from
                    // JPATH_ADMINISTRATOR: at preflight the files are not on disk yet,
                    // so the version-refusal messages below would print as raw keys.
                    try {
                        Factory::getApplication()->getLanguage()->load(
                            'plg_system_cskunenaseo.sys',
                            $parent->getParent()->getPath('source')
                        );
                    } catch (\Throwable $e) {
                        // Untranslated is bad; failing the install over it is worse.
                    }

                    if (version_compare(PHP_VERSION, $this->minimumPhp, '<')) {
                        Factory::getApplication()->enqueueMessage(
                            Text::sprintf('PLG_SYSTEM_CSKUNENASEO_ERROR_PHP_VERSION', $this->minimumPhp, PHP_VERSION),
                            'error'
                        );

                        return false;
                    }

                    if (version_compare(JVERSION, $this->minimumJoomla, '<')) {
                        Factory::getApplication()->enqueueMessage(
                            Text::sprintf('PLG_SYSTEM_CSKUNENASEO_ERROR_JOOMLA_VERSION', $this->minimumJoomla, JVERSION),
                            'error'
                        );

                        return false;
                    }

                    return true;
                }

                /**
                 * Switch the plugin on (first install only) and show the install card.
                 *
                 * @param   string            $type    Install type: install, update, uninstall, discover_install.
                 * @param   InstallerAdapter  $parent  The installer adapter.
                 *
                 * @return  boolean
                 */
                public function postflight(string $type, InstallerAdapter $parent): bool
                {
                    // Joomla calls postflight() on uninstall too. Nothing below should
                    // run when the plugin is on its way out.
                    if (!\in_array($type, ['install', 'update', 'discover_install'], true)) {
                        return true;
                    }

                    Factory::getApplication()->getLanguage()
                        ->load('plg_system_cskunenaseo.sys', JPATH_ADMINISTRATOR);

                    // There is nothing to configure first, so a fresh install should just
                    // work. An update keeps whatever the site owner chose.
                    if ($type !== 'update') {
                        $this->enablePlugin();
                    }

                    $this->showPostInstallMessage($type);

                    if (!is_dir(JPATH_SITE . '/components/com_kunena') || !is_dir(JPATH_LIBRARIES . '/kunena/src')) {
                        Factory::getApplication()->enqueueMessage(
                            Text::_('PLG_SYSTEM_CSKUNENASEO_WARNING_NO_KUNENA'),
                            'warning'
                        );
                    }

                    return true;
                }

                /**
                 * Switch the plugin on.
                 *
                 * @return  void
                 */
                private function enablePlugin(): void
                {
                    try {
                        $db = Factory::getContainer()->get(DatabaseInterface::class);

                        $query = $db->createQuery()
                            ->update($db->quoteName('#__extensions'))
                            ->set($db->quoteName('enabled') . ' = 1')
                            ->where($db->quoteName('type') . ' = ' . $db->quote('plugin'))
                            ->where($db->quoteName('folder') . ' = ' . $db->quote('system'))
                            ->where($db->quoteName('element') . ' = ' . $db->quote('cskunenaseo'));

                        $db->setQuery($query)->execute();
                    } catch (\Throwable $e) {
                        // The site owner can still enable it in the plugin manager.
                    }
                }

                /**
                 * Look up this plugin's extension ID so the install card can deep-link
                 * straight into its settings.
                 *
                 * @return  integer  The extension ID, or 0 when it cannot be resolved.
                 */
                private function getExtensionId(): int
                {
                    try {
                        $db = Factory::getContainer()->get(DatabaseInterface::class);

                        $query = $db->createQuery()
                            ->select($db->quoteName('extension_id'))
                            ->from($db->quoteName('#__extensions'))
                            ->where($db->quoteName('type') . ' = ' . $db->quote('plugin'))
                            ->where($db->quoteName('folder') . ' = ' . $db->quote('system'))
                            ->where($db->quoteName('element') . ' = ' . $db->quote('cskunenaseo'));

                        $db->setQuery($query);

                        return (int) $db->loadResult();
                    } catch (\Throwable $e) {
                        return 0;
                    }
                }

                /**
                 * Echo the install/update card into the installer frame.
                 *
                 * @param   string  $type  Install type, used to pick the wording.
                 *
                 * @return  void
                 */
                private function showPostInstallMessage(string $type): void
                {
                    $messageKey = $type === 'update'
                        ? 'PLG_SYSTEM_CSKUNENASEO_POSTINSTALL_UPDATED'
                        : 'PLG_SYSTEM_CSKUNENASEO_POSTINSTALL_INSTALLED';

                    $extensionId = $this->getExtensionId();

                    $url = $extensionId > 0
                        ? 'index.php?option=com_plugins&task=plugin.edit&extension_id=' . $extensionId
                        : 'index.php?option=com_plugins&view=plugins&filter[folder]=system';

                    $escape = static fn (string $key): string => htmlspecialchars(
                        Text::_($key),
                        ENT_QUOTES | ENT_SUBSTITUTE,
                        'UTF-8'
                    );

                    echo '<div class="card mb-3" style="margin: 20px 0;">'
                        . '<div class="card-body">'
                        . '<h3 class="card-title">' . $escape('PLG_SYSTEM_CSKUNENASEO') . '</h3>'
                        . '<p class="card-text">' . $escape($messageKey) . '</p>'
                        . '<p class="card-text">' . $escape('PLG_SYSTEM_CSKUNENASEO_POSTINSTALL_NEXTSTEPS') . '</p>'
                        . '<a href="' . htmlspecialchars($url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '" class="btn btn-primary text-white">'
                        . $escape('PLG_SYSTEM_CSKUNENASEO_POSTINSTALL_OPEN')
                        . '</a></div></div>';
                }
            }
        );
    }
};
