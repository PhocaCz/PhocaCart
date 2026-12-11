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
namespace Phoca\Component\Phocacart\Administrator\Manufacturer;



defined('_JEXEC') or die();
use Phoca\Component\Phocacart\Administrator\Ordering\Ordering;
use Phoca\Component\Phocacart\Administrator\Product\Product;
use Phoca\Component\Phocacart\Administrator\Route\Route as PhocaRoute;
use Phoca\Component\Phocacart\Administrator\Utils\UtilsSettings;
use Joomla\CMS\Factory;
use Joomla\CMS\Router\Route;
use Phoca\Component\Phocacart\Administrator\I18n\I18nHelper;

class Manufacturer
{


	public static function getAllManufacturers($ordering = 1, $onlyAvailableProducts = 0, $lang = '', $filterProducts = array(), $limitCount = -1) {

		$db 			= Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class);
		$orderingText 	= Ordering::getOrderingText($ordering, 4);

		$wheres		= [];
		$lefts		= [];

		$columns		= 'm.id, m.image, m.description, m.count_products';
		/*$groupsFull		= $columns;
		$groupsFast		= 'm.id';
		$groups			= UtilsSettings::isFullGroupBy() ? $groupsFull : $groupsFast;*/

		$columns .= I18nHelper::sqlCoalesce(['title', 'alias'], 'm', '', '', ',');


		$wheres[]	= ' m.published = 1';

		if ($lang != '' && $lang != '*') {

			$wheres[] 	= UtilsSettings::getLangQuery('m.language', $lang);
		}

		$productTableAdded = 0;

		if ($onlyAvailableProducts == 1) {

			if ($lang != '' && $lang != '*') {
				$wheres[] 	= UtilsSettings::getLangQuery('p.language', $lang);
			}

			$lefts[] = ' #__phocacart_products AS p ON m.id = p.manufacturer_id';
			$productTableAdded = 1;
			$rules = Product::getOnlyAvailableProductRules();
			$wheres = array_merge($wheres, $rules['wheres']);
			$lefts	= array_merge($lefts, $rules['lefts']);
		} else {

			if ($lang != '' && $lang != '*') {
				$wheres[] 	= UtilsSettings::getLangQuery('p.language', $lang);
				$lefts[] = ' #__phocacart_products AS p ON m.id = p.manufacturer_id';
				$productTableAdded = 1;
			}
		}

		if (!empty($filterProducts)) {
			$productIds = implode (',', $filterProducts);
			$wheres[]	= 'p.id IN ('.$productIds.')';
			if ($productTableAdded == 0) {
                $lefts[] = ' #__phocacart_products AS p ON m.id = p.manufacturer_id';
            }
		}

		if ((int)$limitCount > -1) {
		    $wheres[] = " m.count_products > ".(int)$limitCount;
		}

		$q = ' SELECT DISTINCT '.$columns
			.' FROM  #__phocacart_manufacturers AS m'
			. (!empty($lefts) ? ' LEFT JOIN ' . implode( ' LEFT JOIN ', $lefts ) : '')
			. I18nHelper::sqlJoin('#__phocacart_manufacturers_i18n', 'm')
			. (!empty($wheres) ? ' WHERE ' . implode( ' AND ', $wheres ) : '')
			//.' GROUP BY '.$groups
			.' ORDER BY '.$orderingText;

		$db->setQuery($q);

		$items = $db->loadObjectList();

		return $items;
	}

	public static function getManufacturers($itemId, $select = 0) {

		$db = Factory::getContainer()->get('DatabaseDriver');

		if ($select == 1) {
			$query = 'SELECT a.id';
		} else if ($select == 2){
			$query = 'SELECT a.id, a.alias ';
		} else {
			$query = 'SELECT a.id, a.title, a.alias';
		}
		$query .= ' FROM #__phocacart_manufacturers AS a'
				.' LEFT JOIN #__phocacart_products AS p ON a.id = p.manufacturer_id'
				.' WHERE p.id = '.(int) $itemId
                .' ORDER BY a.id';
		$db->setQuery($query);
		if ($select == 1) {
			$mans = $db->loadColumn();
		} else {
			$mans = $db->loadObjectList();
		}

		return $mans;
	}

	public static function getManufacturersByIds($cids) {

		$db = Factory::getContainer()->get('DatabaseDriver');
        if ($cids != '') {//cids is string separated by comma

            $query = 'SELECT a.id FROM #__phocacart_manufacturers AS a'
                . ' LEFT JOIN #__phocacart_products AS p ON a.id = p.manufacturer_id'
                . ' WHERE p.id IN (' . $cids . ')'
                . ' ORDER BY a.id';

            $db->setQuery($query);
            $tags = $db->loadColumn();
            $tags = array_unique($tags);

            return $tags;
        }
        return array();
	}

	public static function getManufacturerRendered($id, $title, $alias, $manufacturerAlias, $type = 1, $catId = 0, $catAlias = '') {
		if ($type == 1 && (int)$id > 0 && $title != '') {

			$link = PhocaRoute::getItemsRoute();
			$link = $link . PhocaRoute::getItemsRouteSuffix($manufacturerAlias, $id, $alias);
			return '<a href="'.Route::_($link).'" >'.$title.'</a>';
		} else {
			return $title;
		}
	}

	public static function getActiveManufacturers($items, $ordering, $manufacturerAlias = 'manufacturer') {

	    $db     = Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class);
	    $o      = [];
        $wheres = [];
        $ordering = Ordering::getOrderingText($ordering, 4);//m
        if ($items != '') {
            $wheres[] = 'm.id IN (' . $items . ')';
            $q = 'SELECT DISTINCT '.I18nHelper::sqlCoalesce(['title'], 'm').', '
				.I18nHelper::sqlCoalesce(['alias'], 'm', '', 'concatid').', '
				.$db->quote($manufacturerAlias).' AS parameteralias, '.$db->quote(ucfirst($manufacturerAlias)).' AS parametertitle FROM #__phocacart_manufacturers AS m'
				. I18nHelper::sqlJoin('#__phocacart_manufacturers_i18n', 'm')
				. (!empty($wheres) ? ' WHERE ' . implode(' AND ', $wheres) : '')
                . ' GROUP BY m.alias, m.title'
                . ' ORDER BY ' . $ordering;

            $db->setQuery($q);
            $o = $db->loadAssocList();

        }
        return $o;
    }

}
?>
