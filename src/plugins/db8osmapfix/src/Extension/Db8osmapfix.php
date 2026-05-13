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

namespace Db8\Plugin\System\Db8osmapfix\Extension;

use Joomla\CMS\Application\CMSApplicationInterface;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Uri\Uri;
use Joomla\Event\Event;
use Joomla\Event\SubscriberInterface;

\defined('_JEXEC') or die;

/**
 * Cleans up OSMap SEF URLs in the rendered response body.
 *
 * OSMap 5.x ships no Joomla 4+ component router, so Joomla falls back to
 * RouterLegacy which leaves view/id/format in the querystring even when
 * those values already match the target menu item's stored link. The
 * result is buggy URLs like /sitemap?view=html&id=1 instead of /sitemap.
 *
 * This plugin enumerates published OSMap menu items, builds the buggy
 * variant of each (alias + the redundant querystring), and replaces every
 * occurrence with the clean alias just before the response is sent. The
 * replacement is scoped to URLs that exactly match an OSMap menu item, so
 * non-OSMap content is unaffected.
 *
 * The plugin must run AFTER any template/extension that renders menus
 * into the body during onAfterRender (e.g. YOOtheme). Its install ordering
 * is therefore set high so it fires last in the subscriber chain.
 *
 * @since  1.0.0
 */
final class Db8osmapfix extends CMSPlugin implements SubscriberInterface
{
	/**
	 * Skip legacy auto-registration: this plugin uses the subscriber pattern only.
	 *
	 * @var    boolean
	 * @since  1.0.0
	 */
	protected $allowLegacyListeners = false;

	/**
	 * Returns the events this subscriber listens to.
	 *
	 * @return  array<string, string>
	 *
	 * @since   1.0.0
	 */
	public static function getSubscribedEvents(): array
	{
		return [
			'onAfterRender' => 'onAfterRender',
		];
	}

	/**
	 * Rewrites OSMap URLs in the response body just before it is sent.
	 *
	 * @param   Event  $event  The onAfterRender event (unused, but required by the dispatcher signature).
	 *
	 * @return  void
	 *
	 * @since   1.0.0
	 */
	public function onAfterRender(Event $event): void
	{
		$app = $this->getApplication();

		if (!$app instanceof CMSApplicationInterface || !$app->isClient('site')) {
			return;
		}

		$menu  = $app->getMenu();
		$items = $menu ? $menu->getItems('component', 'com_osmap') : [];

		if (!$items) {
			return;
		}

		$replacements = [];

		foreach ($items as $item) {
			$params = [];

			foreach (['view', 'id', 'format'] as $key) {
				if (isset($item->query[$key])) {
					$params[$key] = (string) $item->query[$key];
				}
			}

			if (!$params) {
				continue;
			}

			$base = Uri::root(true) . '/' . trim((string) $item->route, '/');

			$replacements[$base . '?' . http_build_query($params, '', '&')]     = $base;
			$replacements[$base . '?' . http_build_query($params, '', '&amp;')] = $base;
		}

		if (!$replacements) {
			return;
		}

		$body = $app->getBody();

		if ($body === null || $body === '') {
			return;
		}

		$app->setBody(strtr($body, $replacements));
	}
}
