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
use Phoca\Component\Phocacart\Administrator\Constants\GroupType;
use Phoca\Component\Phocacart\Administrator\Constants\ProductType;
use Phoca\Component\Phocacart\Administrator\Dispatcher\EventDispatcher;
use Phoca\Component\Phocacart\Administrator\Event;
use Phoca\Component\Phocacart\Administrator\I18n\I18nHelper;

use Phoca\Component\Phocacart\Administrator\Group\Group;
use Phoca\Component\Phocacart\Administrator\Ordering\Ordering;
use Phoca\Component\Phocacart\Administrator\Text\Text as PhocaText;
use Phoca\Component\Phocacart\Administrator\User\User as PhocaUser;
use Phoca\Component\Phocacart\Administrator\Utils\UtilsSettings;
class CategoriesModel extends BaseDatabaseModel
{
	protected $categories = null;
	protected $category_ordering = null;

	public function __construct() {
		parent::__construct();
		/** @var CMSWebApplicationInterface $app */
		$app	= Factory::getApplication();
		$this->setState('filter.language', $app->getLanguageFilter());
	}

	public function getCategoriesList($displaySubcategories = 0) {
		if ($this->categories === null) {
			$this->categories = [];

			/** @var CMSWebApplicationInterface $app */
			$app = Factory::getApplication();
			$params = $app->getParams();
			if(!$params->get('show_categories', 1)) {
                return $this->categories;
            }

			$categoriesOrdering = $this->getCategoryOrdering();

			if ((int)$displaySubcategories > 0) {
				$id = -1; // display subcategories - -1 means to load all items
			} else {
				$id = 0;// display only parent categories
			}

			$query			= $this->getCategoriesListQuery($id, $categoriesOrdering);
			$categories 	= $this->_getList($query);

			if (!empty($categories)) {

				// Parent Only
				foreach ($categories as $k => $v) {
					if ($v->parent_id == 0) {
						$this->categories[$v->id] = $categories[$k];
					}
				}

				// Subcategories
				foreach ($categories as $k => $v) {
					if (isset($this->categories[$v->parent_id])) {
						$this->categories[$v->parent_id]->subcategories[] = $categories[$k];
						$this->categories[$v->parent_id]->numsubcat++;
					}
				}
			}
		}
		return $this->categories;
	}

    private function dispatchLoadColumns(array &$columns)
    {
        $pluginOptions = [];
        EventDispatcher::dispatch(new Event\View\Categories\BeforeLoadColumns('com_phocacart.categories', $pluginOptions));

        $pluginColumns = $pluginOptions['columns'] ?? [];
        array_walk($pluginColumns, function($column) {
            return PhocaText::filterValue($column, 'alphanumeric3');
        });

        $columns = array_merge($columns, $pluginColumns);
    }

	public function getCategoriesListQuery($id, $categoriesOrdering)
    {
		$user 		= PhocaUser::getUser();
		$app		= Factory::getApplication();
		$params 	= $app->getParams();
        $db 		= $this->getDatabase();

        $where		= [];
        $join		= [];

        $join[] = 'LEFT JOIN #__phocacart_item_groups AS gc ON c.id = gc.item_id AND gc.type = ' . GroupType::Category;

        $where[] = 'c.published = 1';
        $where[] = 'c.type IN (' . implode(', ', [ProductType::Common, ProductType::Shop]) . ')';

		if ($display_categories = $params->get('display_categories', [])) {
			$where[] = 'c.id IN (' . implode(', ', $display_categories) . ')';
		}

		if ($hide_categories = $params->get('hide_categories', [])) {
			$where[] = 'c.id NOT IN (' . implode(', ', $hide_categories) . ')';
		}

		if ($id != -1) {
			$where[] = 'c.parent_id = ' . (int)$id;
		}

		if ($this->getState('filter.language')) {
			$where[] =  ' c.language IN (' . $db->quote($app->getLanguage()->getTag()) . ', ' . $db->quote('*') . ')';
		}

		$where[] = 'c.access IN (' . implode(',', $user->getAuthorisedViewLevels()) . ')';
		$where[] = '(gc.group_id IN (' . implode(',', Group::getGroupsById($user->id, 1, 1)) . ') OR gc.group_id IS NULL)';

        $columns = ['c.id', 'c.title', 'c.alias', 'c.image', 'c.description', 'c.icon_class', 'c.parent_id'];
        $this->dispatchLoadColumns($columns);
		$columns = array_unique($columns);

        if (UtilsSettings::isFullGroupBy()) {
            $groupBy = $columns;
            if (I18nHelper::isI18n()) {
                $groupBy[] = 'coalesce(i18n_c.title, c.title)';
                $groupBy[] = 'coalesce(i18n_c.alias, c.alias)';
                $groupBy[] = 'i18n_c.description';
            } else {
                $groupBy[] = 'c.title';
                $groupBy[] = 'c.alias';
                $groupBy[] = 'c.description';
            }
        } else {
            $groupBy = ['c.id'];
        }

        $join[] = I18nHelper::sqlJoin('#__phocacart_categories_i18n', 'c');
        $columns[] = I18nHelper::sqlCoalesce(['title'], 'c');
        $columns[] = I18nHelper::sqlCoalesce(['alias'], 'c');
        $columns[] = I18nHelper::sqlCoalesce(['description'], 'c');


        $columns[] = 'c.parent_id as parentid';
        $columns[] = '0 AS numsubcat';

		$query =  'SELECT ' . implode(', ', $columns)
		. ' FROM #__phocacart_categories AS c'
		. ' ' . implode(' ', $join)
		. ' WHERE ' . implode(' AND ', $where)
		. ' GROUP BY ' . implode(', ', $groupBy)
		. ' ORDER BY ' . $categoriesOrdering;


		return $query;
	}

	private function getCategoryOrdering() {
		if (empty($this->category_ordering)) {
			$app						= Factory::getApplication();
			$params 					= $app->getParams();
			$ordering					= $params->get( 'category_ordering', 1 );
			$this->category_ordering 	= Ordering::getOrderingText($ordering, 1);
		}
		return $this->category_ordering;
	}
}

