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

namespace Phoca\Component\Phocacart\Site\Helper;



defined('_JEXEC') or die;
use Phoca\Component\Phocacart\Administrator\Category\CategoryMultiple;
use Phoca\Component\Phocacart\Administrator\Route\Route as PhocaRoute;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Associations;
use Phoca\Component\Phocacart\Administrator\I18n\I18nHelper;


abstract class AssociationHelper
{
    private static function getJoomlaAssociations($id = 0, $view = null)
    {
        $input = Factory::getApplication()->getInput();
        $view  = $view === null ? $input->get('view') : $view;
        $id    = empty($id) ? $input->getInt('id') : $id;

        if (!$id) {
            return [];
        }

        if ($view === 'item') {
            $associations = Associations::getAssociations('com_phocacart', '#__phocacart_products', 'com_phocacart.item', $id, 'id', 'alias', false);

            $return = [];

            foreach ($associations as $tag => $item) {
                $idA     = explode(":", $item->id);
                $idAlias = '';
                if (isset($idA[1])) {
                    $idAlias = $idA[1];
                }
                $id = (int) $item->id;

                $catidA = CategoryMultiple::getCategories($id, 3);
                $catid  = 0;
                if (isset($catidA[0]->id)) {
                    $catid = $catidA[0]->id;
                }
                $catidAlias = '';
                if (isset($catidA[0]->alias)) {
                    $catidAlias = $catidA[0]->alias;
                }

                $return[$tag] = PhocaRoute::getItemRoute((int) $id, (int) $catid, $idAlias, $catidAlias, array(0 => $tag));
            }

            return $return;
        } else if ($view === 'category') {
            $associations = Associations::getAssociations('com_phocacart', '#__phocacart_categories', 'com_phocacart.category', $id, 'id', 'alias', false);

            $return = [];

            foreach ($associations as $tag => $item) {
                $idA     = explode(":", $item->id);
                $idAlias = '';
                if (isset($idA[1])) {
                    $idAlias = $idA[1];
                }
                $id = (int) $item->id;

                $return[$tag] = PhocaRoute::getCategoryRoute((int) $id, $idAlias, array(0 => $tag));// tag = lang
            }

            return $return;
        }

        return [];
    }

    public static function getI18nAssociations($id = 0, $view = null)
    {
        $input = Factory::getApplication()->getInput();
        $view   = $view === null ? $input->get('view') : $view;
        $id     = empty($id) ? $input->getInt('id') : $id;
        $languages    = I18nHelper::getI18nLanguages();
        $associations = [];

        if ($view === 'account') {
            foreach ($languages as $langTag => $language) {
                $associations[$langTag] = PhocaRoute::getAccountRoute($id, 0, $langTag);
            }
        } elseif ($view === 'categories') {
            foreach ($languages as $langTag => $language) {
                $associations[$langTag] = PhocaRoute::getCategoriesRoute([$langTag]);
            }
        } elseif ($view === 'category') {
            if (!$id) {
                return [];
            }

            foreach ($languages as $langTag => $language) {
                $associations[$langTag] = PhocaRoute::getCategoryRoute($id, '', [$langTag]);
            }
        } else if ($view === 'checkout') {
            foreach ($languages as $langTag => $language) {
                $associations[$langTag] = PhocaRoute::getCheckoutRoute($id, 0, $langTag);
            }
        } elseif ($view === 'comparison') {
            foreach ($languages as $langTag => $language) {
                $associations[$langTag] = PhocaRoute::getComparisonRoute($id, 0, $langTag);
            }
        } elseif ($view === 'download') {
            foreach ($languages as $langTag => $language) {
                $associations[$langTag] = PhocaRoute::getDownloadRoute($id, 0, $langTag);
            }
        } elseif ($view === 'feed') {
            foreach ($languages as $langTag => $language) {
                $associations[$langTag] = PhocaRoute::getFeedRoute($id, '', 0, $langTag);
            }
        } elseif ($view === 'info') {
            foreach ($languages as $langTag => $language) {
                $associations[$langTag] = PhocaRoute::getInfoRoute($id, 0, $langTag);
            }
        } elseif ($view === 'item') {
            if (!$id) {
                return [];
            }

            foreach ($languages as $langTag => $language) {
                $categories = CategoryMultiple::getCategories($id, 3);
                $catId      = $categories[0]->id ?? 0;

                $associations[$langTag] = PhocaRoute::getItemRoute($id, $catId, '', '', [$langTag]);
            }
        } elseif ($view === 'items') {
            $search = $input->get('search', '');
            foreach ($languages as $langTag => $language) {
                $associations[$langTag] = PhocaRoute::getItemsRoute('', '', 'search', $search, $langTag);
            }
        } elseif ($view === 'payment') {
            foreach ($languages as $langTag => $language) {
                $associations[$langTag] = PhocaRoute::getPaymentRoute($id, 0, $langTag);
            }
        } elseif ($view === 'orders') {
            foreach ($languages as $langTag => $language) {
                $associations[$langTag] = PhocaRoute::getOrdersRoute($id, 0, $langTag);
            }
        } elseif ($view === 'pos') {
            foreach ($languages as $langTag => $language) {
                $associations[$langTag] = PhocaRoute::getPosRoute($input->get('ticketid', 1), $input->get('unitid', 0), $input->get('sectionid', 0), $input->get('page', ''));
            }
        } elseif ($view === 'question') {
            foreach ($languages as $langTag => $language) {
                $associations[$langTag] = PhocaRoute::getQuestionRoute($id, 0, '', '', '', $langTag);
            }
        } elseif ($view === 'terms') {
            foreach ($languages as $langTag => $language) {
                $associations[$langTag] = PhocaRoute::getTermsRoute($id, 0, '', $langTag);
            }
        } else if ($view === 'wishlist') {
            foreach ($languages as $langTag => $language) {
                $associations[$langTag] = PhocaRoute::getWishListRoute($id, 0, $langTag);
            }
        } else {
            return self::getJoomlaAssociations($id, $view);
        }

        return $associations;
    }

	public static function getAssociations($id = 0, $view = null)
	{

        if (I18nHelper::isI18n()) {
            return self::getI18nAssociations($id, $view);
        } else {
            return self::getJoomlaAssociations($id, $view);
        }
	}
}
