<?php
/**
 * @package   Phoca Cart
 * @author    Jan Pavelka - https://www.phoca.cz
 * @copyright Copyright (C) Jan Pavelka https://www.phoca.cz
 * @license   http://www.gnu.org/licenses/gpl-2.0.html GNU/GPLv2 and later
 * @cms       Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license   http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 */
namespace Phoca\Component\Phocacart\Administrator\Feed;



defined('_JEXEC') or die();
use Phoca\Component\Phocacart\Administrator\Plugin\Plugin;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;

class Feed
{
	public static function getFeed($id) {

		$db = Factory::getContainer()->get('DatabaseDriver');

		$q = ' SELECT a.id, a.title, a.item_params, a.feed_params, a.feed_plugin, a.header, a.footer, a.root, a.item, a.language, a.currency_id'
			.' FROM #__phocacart_feeds AS a'
			.' WHERE a.id = '.(int) $id
			.' AND a.published = 1';
		$db->setQuery($q);


		$feed = $db->loadAssoc();


		if (!empty($feed)) {
			return $feed;
		}

		return false;
	}


	public static function getFeedPluginMethods($namePlugin = '', $returnFormItem = 0) {

		$plugin = [];
		$plugin['name'] = $namePlugin;
		$plugin['group'] = 'pcf';
		$plugin['title'] = 'Phoca Cart Feed';
		$plugin['selecttitle'] = Text::_('COM_PHOCACART_SELECT_FEED_PLUGIN');
		$plugin['returnform'] = $returnFormItem;

		return Plugin::getPluginMethods($plugin);
	}
}
?>
