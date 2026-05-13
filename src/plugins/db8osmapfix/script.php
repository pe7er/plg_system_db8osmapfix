<?php

/**
 * @package     Joomla.Plugin
 * @subpackage  system.db8osmapfix
 *
 * @author      Peter Martin <joomla@db8.nl>
 * @copyright   (C) 2026 Peter Martin
 * @link        https://extensions.db8.nl
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Installer\InstallerAdapter;
use Joomla\CMS\Installer\InstallerScriptInterface;
use Joomla\Database\DatabaseInterface;

return new class () implements InstallerScriptInterface {
	/**
	 * Plugin element name (must match the XML <name> minus the plg_<group>_ prefix).
	 *
	 * @var    string
	 * @since  1.0.0
	 */
	private const ELEMENT = 'db8osmapfix';

	/**
	 * Folder (plugin group) the plugin lives in.
	 *
	 * @var    string
	 * @since  1.0.0
	 */
	private const FOLDER = 'system';

	/**
	 * Ordering value applied to the plugin so it fires AFTER YOOtheme and any
	 * other extension that injects markup into the response body during
	 * onAfterRender. See PLG_SYSTEM_DB8OSMAPFIX_ORDERING_NOTE.
	 *
	 * @var    integer
	 * @since  1.0.0
	 */
	private const REQUIRED_ORDERING = 99;

	/**
	 * Called on a fresh install.
	 *
	 * @param   InstallerAdapter  $adapter  The installer adapter.
	 *
	 * @return  boolean
	 *
	 * @since   1.0.0
	 */
	public function install(InstallerAdapter $adapter): bool
	{
		return true;
	}

	/**
	 * Called when the plugin is updated over an existing install.
	 *
	 * @param   InstallerAdapter  $adapter  The installer adapter.
	 *
	 * @return  boolean
	 *
	 * @since   1.0.0
	 */
	public function update(InstallerAdapter $adapter): bool
	{
		return true;
	}

	/**
	 * Called on uninstall.
	 *
	 * @param   InstallerAdapter  $adapter  The installer adapter.
	 *
	 * @return  boolean
	 *
	 * @since   1.0.0
	 */
	public function uninstall(InstallerAdapter $adapter): bool
	{
		return true;
	}

	/**
	 * Runs before the install/update/discover_install/uninstall payload is applied.
	 *
	 * @param   string            $type     One of install, update, discover_install, uninstall.
	 * @param   InstallerAdapter  $adapter  The installer adapter.
	 *
	 * @return  boolean
	 *
	 * @since   1.0.0
	 */
	public function preflight(string $type, InstallerAdapter $adapter): bool
	{
		return true;
	}

	/**
	 * Runs after the install/update/discover_install payload is applied.
	 *
	 * Forces the plugin's ordering to a value that places it after any other
	 * onAfterRender subscribers that mutate the response body (notably the
	 * YOOtheme system plugin). Without this, our string replacement runs
	 * against a body that does not yet contain the rendered menu/template
	 * markup and silently matches zero occurrences.
	 *
	 * @param   string            $type     One of install, update, discover_install, uninstall.
	 * @param   InstallerAdapter  $adapter  The installer adapter.
	 *
	 * @return  boolean
	 *
	 * @since   1.0.0
	 */
	public function postflight(string $type, InstallerAdapter $adapter): bool
	{
		if (!\in_array($type, ['install', 'update', 'discover_install'], true)) {
			return true;
		}

		$db = Factory::getContainer()->get(DatabaseInterface::class);

		$query = $db->getQuery(true)
			->update($db->quoteName('#__extensions'))
			->set($db->quoteName('ordering') . ' = ' . (int) self::REQUIRED_ORDERING)
			->where($db->quoteName('type') . ' = ' . $db->quote('plugin'))
			->where($db->quoteName('folder') . ' = ' . $db->quote(self::FOLDER))
			->where($db->quoteName('element') . ' = ' . $db->quote(self::ELEMENT));

		$db->setQuery($query)->execute();

		$adapter->getParent()->set(
			'message',
			'Plugin ordering set to ' . self::REQUIRED_ORDERING
			. ' so onAfterRender runs after YOOtheme.'
		);

		return true;
	}
};
