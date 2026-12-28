<?php
/* @package Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */

namespace Phoca\Component\Phocacart\Site\Model;




defined('_JEXEC') or die();

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\CMS\Table\Table;
use Phoca\Component\Phocacart\Administrator\Constants\GroupType;
use Phoca\Component\Phocacart\Administrator\Constants\ProductType;
use Phoca\Component\Phocacart\Administrator\Dispatcher\EventDispatcher;
use Phoca\Component\Phocacart\Administrator\Event;
use Phoca\Component\Phocacart\Administrator\I18n\I18nHelper;
//use Calculation;

use Phoca\Component\Phocacart\Administrator\Calculation\Calculation;
use Phoca\Component\Phocacart\Administrator\Category\Category as PhocaCategory;
use Phoca\Component\Phocacart\Administrator\Category\CategoryMultiple;
use Phoca\Component\Phocacart\Administrator\Group\Group;
use Phoca\Component\Phocacart\Administrator\Ordering\Ordering;
use Phoca\Component\Phocacart\Administrator\Pagination\Pagination;
use Phoca\Component\Phocacart\Administrator\Render\RenderFront;
use Phoca\Component\Phocacart\Administrator\Text\Text as PhocaText;
use Phoca\Component\Phocacart\Administrator\User\User as PhocaUser;
use Phoca\Component\Phocacart\Administrator\Utils\UtilsSettings;
class CategoryModel extends BaseDatabaseModel
{
	protected $item 				= null;
	protected ?array $item_ordering = null;
	protected $layout_type			= null;
	protected $category 			= null;
	protected $subcategories 		= null;
	protected $category_ordering	= null;
	protected $pagination			= null;
	protected $total				= null;
	protected $ordering				= null;
	protected $category_layout_plugin	= '';

	public function __construct() {
		parent::__construct();

		$app					= Factory::getApplication();
		$paramsC 				= $app->getParams();
		$item_pagination		= (int)$paramsC->get( 'item_pagination_default', '20' );
		$item_ordering			= $paramsC->get( 'item_ordering', 1 );
		$layout_type			= $paramsC->get( 'layout_type', 'grid' );

		$this->category_layout_plugin	= $paramsC->get( 'category_layout_plugin', '' );

		$limit					= Pagination::getMaximumLimit($app->getUserStateFromRequest('com_phocacart.limit', 'limit', $item_pagination, 'int'));

		$this->setState('limit', $limit);
		$this->setState('limitstart', $app->getInput()->get('limitstart', 0, 'int'));
		$this->setState('limitstart', ($this->getState('limit') != 0 ? (int)(floor($this->getState('limitstart') / $this->getState('limit')) * $this->getState('limit')) : 0));
		$this->setState('filter.language',$app->getLanguageFilter());
		$this->setState('filter_order', $app->getInput()->get('filter_order', 'ordering'));
		$this->setState('filter_order_dir', $app->getInput()->get('filter_order_Dir', 'ASC'));
		$this->setState('itemordering', $app->getUserStateFromRequest('com_phocacart.itemordering', 'itemordering', $item_ordering, 'int'));
		$this->setState('layouttype', $app->getUserStateFromRequest('com_phocacart.layouttype', 'layouttype', $layout_type, 'string'));
	}

	public function getLayoutType() {
		$layoutType 	= $this->getState('layouttype');
		$layoutType		= RenderFront::getLayoutType($layoutType);
		return $layoutType;
	}

	public function getPagination($categoryId) {
		if (empty($this->pagination)) {
// jimport('joomla.html.pagination');
			$this->pagination = new Pagination( $this->getTotal($categoryId), $this->getState('limitstart'), $this->getState('limit') );
		}
        $this->pagination->hideEmptyLimitstart = true;
		return $this->pagination;
	}

	function getOrdering() {
		if(empty($this->ordering)) {
			$this->ordering = Ordering::renderOrderingFront($this->getState('itemordering'), 0);
		}
		return $this->ordering;
	}

	public function getTotal($categoryId) {
		if (empty($this->total)) {
			$query = $this->getItemListQuery($categoryId, 1);
			$this->total = $this->_getListCount($query);
		}
		return $this->total;
	}

	public function getItemList($categoryId) {
		if (empty($this->item)) {
			$query			= $this->getItemListQuery( $categoryId);
			$this->item		= $this->_getList( $query ,$this->getState('limitstart'), $this->getState('limit'));

			if (!empty($this->item)) {
				foreach ($this->item as $v) {
					Calculation::changePrice($v);
				}
			}
		}
		return $this->item;
	}

	public function getCategory($categoryId) {
		if (empty($this->category)) {
			$query					= $this->getCategoriesQuery($categoryId);
			$this->category 		= $this->_getList($query, 0, 1);
		}

		return $this->category;
	}

	public function getSubcategories($categoryId) {
		if (empty($this->subcategories)) {
			$query					= $this->getCategoriesQuery( $categoryId, true);
			$this->subcategories 	= $this->_getList( $query );
		}
		return $this->subcategories;
	}

    private function dispatchCategoryLayout(array &$ordering, array &$columns): void
    {
        if (!$this->category_layout_plugin) {
            return;
        }

        $plugin = PhocaText::filterValue($this->category_layout_plugin, 'alphanumeric2');
        $pluginOptions = [];

        EventDispatcher::dispatch(new Event\Layout\Category\GetOptions('com_phocacart.category', $pluginOptions, [
            'pluginname' => $plugin,
		]));

        $pluginOrdering = PhocaText::filterValue($pluginOptions['ordering'] ?? '', 'alphanumeric5');
        $pluginColumns = $pluginOptions['columns'] ?? [];
        array_walk($pluginColumns, function($column) {
           return PhocaText::filterValue($column, 'alphanumeric3');
        });

        if ($pluginOrdering) {
            array_unshift($ordering, $pluginOrdering);
        }

        $columns = array_merge($columns, $pluginColumns);
    }

    private function dispatchLoadColumns(array &$columns)
    {
        $pluginOptions = [];
        EventDispatcher::dispatch(new Event\View\Category\BeforeLoadColumns('com_phocacart.category', $pluginOptions));

        $pluginColumns = $pluginOptions['columns'] ?? [];
        array_walk($pluginColumns, function($column) {
            return PhocaText::filterValue($column, 'alphanumeric3');
        });

        $columns = array_merge($columns, $pluginColumns);
    }

	protected function getItemListQuery($categoryId, bool $isCountQuery = false) {
		$app		= Factory::getApplication();
		$user 		= PhocaUser::getUser();
        $lang 		= $app->getLanguage()->getTag();

        $categoryId = max((int) $categoryId, 0);

		$params 	= $app->getParams();
		$join	    = [];
        $where		= [];

        $where[] = 'a.published = 1';
        $where[] = 'c.published = 1';

		if (!$params->get('sql_products_skip_category_type', false)) {
            $where[] = 'c.type IN (' . implode(', ', [ProductType::Common, ProductType::Shop]) . ')';
        }

		if ($this->getState('filter.language')) {
			$where[] 	= UtilsSettings::getLangQuery('a.language', $lang);
			$where[] 	= UtilsSettings::getLangQuery('c.language', $lang);
		}

		if (!$params->get('sql_products_skip_access', false)) {
            $userLevels	= $user->getAuthorisedViewLevels();
			$where[] = 'c.access IN (' . implode(', ', $userLevels) . ')';
			$where[] = 'a.access IN (' . implode(', ', $userLevels) . ')';
        }

        $userGroups = Group::getGroupsById($user->id, GroupType::User, 1);
		if (!$params->get('sql_products_skip_group', false)) {
			$where[] = '(ga.group_id IN (' . implode(', ', $userGroups) . ') OR ga.group_id IS NULL)';
			$where[] = '(gc.group_id IN (' . implode(', ', $userGroups) . ') OR gc.group_id IS NULL)';
		}

		if ($params->get( 'hide_products_out_of_stock', false)) {
			$where[] = 'a.stock > 0';
		}

        $subWherePcCat 	= '';
        if ($categoryId) {
            $subWherePcCat 		= ' AND pc.category_id = ' . $categoryId;

            // Display products not only from current category but even from all subcategories
            if ($params->get('display_products_all_subcategories', false)) {
                $categoryChildrenId = CategoryMultiple::getCategoryChildrenString($categoryId, (string)$categoryId);
                if ($categoryChildrenId) {
                    $where[] = 'c.id IN (' . $categoryChildrenId . ')';
                    $subWherePcCat = 'AND pc.category_id IN (' . $categoryChildrenId . ')';
                } else {
                    $where[] = 'c.id = ' . $categoryId;
                }
            } else {
                $where[] = 'c.id = ' . $categoryId;
            }
        }

        $join[] = 'LEFT JOIN #__phocacart_product_categories AS pc ON pc.product_id = a.id ' . $subWherePcCat;
        $join[] = 'LEFT JOIN #__phocacart_categories AS c ON c.id = pc.category_id';
        $join[] = 'LEFT JOIN #__phocacart_manufacturers AS m ON m.id = a.manufacturer_id';

        if (!$params->get('sql_products_skip_attributes', false)) {
            $join[] = 'LEFT JOIN #__phocacart_attributes AS at ON a.id = at.product_id AND at.id > 0 AND at.required = 1';
        }

        if (!$params->get('sql_products_skip_group', false)) {
            $join[] = 'LEFT JOIN #__phocacart_item_groups AS ga ON a.id = ga.item_id AND ga.type = 3';// type 3 is product
            $join[] = 'LEFT JOIN #__phocacart_item_groups AS gc ON c.id = gc.item_id AND gc.type = 2';// type 2 is category
        }

		if ($isCountQuery) {
			$query = 'SELECT a.id'
			. ' FROM #__phocacart_products AS a'
			. ' ' . implode(' ', $join)
			. ' WHERE ' . implode(' AND ', $where)
			. ' GROUP BY a.id';
		} else {
			$join[] = 'LEFT JOIN #__phocacart_reviews AS r ON a.id = r.product_id AND r.id > 0';

			if (!$params->get('sql_products_skip_tax', false)) {
				$join[] = 'LEFT JOIN #__phocacart_taxes AS t ON t.id = a.tax_id';
                $join[] = I18nHelper::sqlJoin('#__phocacart_taxes_i18n', 't');
			}

			if (!$params->get('sql_products_skip_group', false)) {
				// user is in more groups, select lowest price by best group
				$join[] = 'LEFT JOIN #__phocacart_product_price_groups AS ppg ON a.id = ppg.product_id AND ppg.group_id IN (SELECT group_id FROM #__phocacart_item_groups WHERE item_id = a.id AND group_id IN (' . implode(', ', $userGroups) . ') AND type = 3)';
				// user is in more groups, select highest points by best group
				$join[] = 'LEFT JOIN #__phocacart_product_point_groups AS pptg ON a.id = pptg.product_id AND pptg.group_id IN (SELECT group_id FROM #__phocacart_item_groups WHERE item_id = a.id AND group_id IN (' . implode(', ', $userGroups) . ') AND type = 3)';
			}

            $ordering = Ordering::getOrdering($this->getState('itemordering'), 0, true);
            $columns = [
                'a.id', 'a.image', 'a.unit_amount', 'a.unit_unit',
                'a.sku', 'a.ean', 'a.upc', 'a.type', 'a.points_received', 'a.price_original',
                'a.stock', 'a.stock_calculation', 'a.min_quantity', 'a.min_multiple_quantity', 'a.max_quantity',
                'a.stockstatus_a_id', 'a.stockstatus_n_id', 'a.date', 'a.sales', 'a.featured',
                'a.external_id', 'a.unit_amount', 'a.unit_unit', 'a.external_link', 'a.external_text', 'a.price', 'a.gift_types',
                'a.public_play_file', 'a.public_play_text', 'a.params',
                'a.subscription_period', 'a.subscription_unit', 'a.subscription_signup_fee', 'a.subscription_renewal_discount', 'a.subscription_renewal_discount_calculation_type', 'a.subscription_grace_period_days'
            ];

            $this->dispatchCategoryLayout($ordering, $columns);
            $this->dispatchLoadColumns($columns);

            $columns = array_unique($columns);

            if (UtilsSettings::isFullGroupBy()) {
                $groupBy = $columns;
                if (!$params->get('sql_products_skip_tax', false)) {
                    $groupBy[] = 't.id';
                    $groupBy[] = 't.tax_rate';
                    $groupBy[] = 't.calculation_type';
                    $groupBy[] = 't.title';
                }

                if (!$params->get('sql_products_skip_attributes', false)) {
                    $groupBy[] = 'at.required';
                }

                $groupBy[] = 'a.title';
                $groupBy[] = 'a.alias';
                $groupBy[] = 'a.description';

                if (I18nHelper::isI18n()) {
                    $groupBy[] = 'i18n_a.title';
                    $groupBy[] = 'i18n_a.alias';
                    $groupBy[] = 'i18n_a.description';
                }
            } else {
                $groupBy = ['a.id'];
            }

            $columns[] = 'm.id as manufacturerid';
            //if (I18nHelper::isI18n()) {
                $join[] = I18nHelper::sqlJoin('#__phocacart_products_i18n');
                $join[] = I18nHelper::sqlJoin('#__phocacart_manufacturers_i18n', 'm');
                $columns[] = I18nHelper::sqlCoalesce(['title']);
                $columns[] = I18nHelper::sqlCoalesce(['alias']);
                $columns[] = I18nHelper::sqlCoalesce(['description']);
                $columns[] = I18nHelper::sqlCoalesce(['title'], 'm', 'manufacturer');
                $columns[] = I18nHelper::sqlCoalesce(['alias'], 'm', 'manufacturer');
           /* } else {
                $columns[] = 'a.title';
                $columns[] = 'a.alias';
                $columns[] = 'a.description';
                $columns[] = 'm.title as manufacturertitle';
                $columns[] = 'm.alias as manufactureralias';
            }*/

            if ($params->get('switch_image_category_items', false)) {
                $columns[] = '(SELECT im.image FROM #__phocacart_product_images im WHERE im.product_id = a.id ORDER BY im.ordering LIMIT 1) as additional_image';
            }

            $columns[] = 'GROUP_CONCAT(DISTINCT c.id) AS catid';
            $columns[] = 'GROUP_CONCAT(DISTINCT c.title) AS cattitle';
            $columns[] = 'GROUP_CONCAT(DISTINCT c.alias) AS catalias';

			if (!$params->get('sql_products_skip_tax', false)) {
                $columns[] = 't.id as taxid';
                $columns[] = 't.tax_rate as taxrate';
                $columns[] = 't.calculation_type as taxcalculationtype';
                //$columns[] = 't.title as taxtitle';
                $columns[] = I18nHelper::sqlCoalesce(['title'], 't', 'tax');
                $columns[] = 't.tax_hide as taxhide';
			} else {
                $columns[] = 'NULL as taxid';
                $columns[] = 'NULL as taxrate';
                $columns[] = 'NULL as taxcalculationtype';
                $columns[] = 'NULL as taxtitle';
                $columns[] = 'NULL as taxhide';
			}

			if (!$params->get('sql_products_skip_attributes', false)) {
                $columns[] = 'at.required AS attribute_required';
            } else {
                $columns[] = '0 AS attribute_required';
            }

			if (!$params->get('sql_products_skip_group', false)) {
                $columns[] = 'MIN(ppg.price) as group_price';
                $columns[] = 'MAX(pptg.points_received) as group_points_received';
            } else {
                $columns[] = 'NULL as group_price';
                $columns[] = 'NULL as group_points_received';
            }

            $columns[] = 'AVG(r.rating) AS rating';

			$query = 'SELECT ' . implode(', ', $columns)
			. ' FROM #__phocacart_products AS a'
			. ' ' . implode(' ', $join)
			. ' WHERE ' . implode(' AND ', $where)
			. ' GROUP BY ' . implode(', ', $groupBy)
			. ' ORDER BY ' . implode(', ', $ordering);
		}

		return $query;
	}

	protected function getCategoriesQuery($categoryId, bool $isSubcategoriesQuery = false) {
		$user 		= PhocaUser::getUser();

        $where		= [];
        $join		= [];

        $join[] = 'LEFT JOIN #__phocacart_item_groups AS gc ON c.id = gc.item_id AND gc.type = ' . GroupType::Category;

        if (I18nHelper::isI18n()) {
            $join[] = I18nHelper::sqlJoin('#__phocacart_categories_i18n', 'c');
        }

		if ($isSubcategoriesQuery) {
			$where[] = 'c.parent_id = ' . (int)$categoryId;
			$categoryOrdering 	= $this->getCategoryOrdering();
		} else {
			$where[] = 'c.id = ' . (int)$categoryId;
            $join[] = 'LEFT JOIN #__phocacart_categories AS cc ON cc.id = c.parent_id';
            if (I18nHelper::isI18n()) {
                $join[] = I18nHelper::sqlJoin('#__phocacart_categories_i18n', 'cc');
            }
		}

		$where[] = 'c.published = 1';
		$where[] = 'c.type IN (' . implode(', ', [ProductType::Common, ProductType::Shop]) . ')';
		$where[] = 'c.access IN ('. implode (',', $user->getAuthorisedViewLevels()) . ')';
		$where[] = '(gc.group_id IN (' . implode (',', Group::getGroupsById($user->id,  GroupType::User, 1)) . ') OR gc.group_id IS NULL)';

		if ($this->getState('filter.language')) {
			$lang 		= Factory::getApplication()->getLanguage()->getTag();
			$where[] 	= UtilsSettings::getLangQuery('c.language', $lang);
		}

		if ($isSubcategoriesQuery) {
           /* if (I18nHelper::isI18n()) {
                $columns    = 'c.id, c.parent_id, coalesce(i18n_c.title, c.title) as title, i18n_c.title_long, coalesce(i18n_c.alias, c.alias) as alias, c.image';
                $groupsFull = 'c.id, c.parent_id, coalesce(i18n_c.title, c.title), i18n_c.title_long, coalesce(i18n_c.alias, c.alias), c.image';
            } else {
                $columns    = 'c.id, c.parent_id, c.title, c.title_long, c.alias, c.image';
                $groupsFull = 'c.id, c.parent_id, c.title, c.title_long, c.alias, c.image';
            }*/

            $columns =  'c.id, c.parent_id,' . I18nHelper::sqlCoalesce(['title', 'alias', 'title_long'], 'c') . ', c.image';

            $groupsFull = 'c.id, c.parent_id, c.title, c.title_long, c.alias, c.image';
			$groupsFast	= 'c.id';
			$groupBy	= UtilsSettings::isFullGroupBy() ? $groupsFull : $groupsFast;

			$query = 'SELECT ' . $columns
				. ' FROM #__phocacart_categories AS c'
				. ' ' . implode(' ', $join)
				. ' WHERE ' . implode( " AND ", $where)
				. ' GROUP BY ' . $groupBy
				. ' ORDER BY ' . $categoryOrdering;
		} else {
           /* if (I18nHelper::isI18n()) {
                $columns	= 'c.id, c.parent_id, coalesce(i18n_c.title, c.title) as title, i18n_c.title_long, coalesce(i18n_c.alias, c.alias) as alias, c.image,'
                    . ' i18n_c.description, i18n_c.metatitle, i18n_c.metakey, i18n_c.metadesc, c.metadata,'
                    . ' coalesce(i18n_cc.title, cc.title) as parenttitle, c.parent_id as parentid, coalesce(i18n_cc.alias, cc.alias) as parentalias';
            } else {
                $columns	= 'c.id, c.parent_id, c.title, c.title_long, c.alias, c.image, c.description, c.metatitle, c.metakey, c.metadesc, c.metadata,'
                    . ' cc.title as parenttitle, c.parent_id as parentid, cc.alias as parentalias';
            }*/

            $columns =  'c.id, c.parent_id,' . I18nHelper::sqlCoalesce(['title', 'alias', 'title_long', 'description', 'description_bottom', 'metatitle', 'metakey', 'metadesc'], 'c') . ', c.metadata, c.image,'
            . 'c.parent_id as parentid, '.I18nHelper::sqlCoalesce(['title', 'alias'], 'cc', 'parent') . ', c.image';


			$query = ' SELECT ' . $columns
				. ' FROM #__phocacart_categories AS c'
                . ' ' . implode(' ', $join)
				. ' WHERE ' . implode( ' AND ', $where )
				. ' ORDER BY c.ordering';
		}

		return $query;
	}

	protected function getCategoryOrdering() {
		if (empty($this->category_ordering)) {
			$app						= Factory::getApplication();
			$params						= $app->getParams();
			$ordering					= $params->get( 'category_ordering', 1 );
			$this->category_ordering 	= Ordering::getOrderingText($ordering, 1, true);
		}
		return $this->category_ordering;
	}

	public function hit($pk = 0) {
		$input = Factory::getApplication()->getInput();
		$hitcount = $input->getInt('hitcount', 1);

		if ($hitcount) {
			$pk = (!empty($pk)) ? $pk : (int) $this->getState('cateogry.id');

			$db = Factory::getContainer()->get('DatabaseDriver');
			Factory::getApplication()->bootComponent('com_phocacart')->getMVCFactory()->createTable('Category', 'Table', []);
			$table = new \Joomla\CMS\Table\Content($db);

			//$table = Table::getInstance('Category', 'Table');
			$table->load($pk);
			$table->hit($pk);
		}

		return true;
	}
}
