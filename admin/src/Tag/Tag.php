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
namespace Phoca\Component\Phocacart\Administrator\Tag;



defined('_JEXEC') or die();

use Phoca\Component\Phocacart\Administrator\Category\Category as PhocaCategory;
use Phoca\Component\Phocacart\Administrator\Ordering\Ordering;
use Phoca\Component\Phocacart\Administrator\Product\Product;
use Phoca\Component\Phocacart\Administrator\Render\RenderStyle;
use Phoca\Component\Phocacart\Administrator\Route\Route as PhocaRoute;
use Phoca\Component\Phocacart\Administrator\Utils\Utils;
use Phoca\Component\Phocacart\Administrator\Utils\UtilsSettings;
use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Language\Text;
use Joomla\Registry\Registry;
use Phoca\Component\Phocacart\Administrator\Constants\TagType;
use Phoca\Component\Phocacart\Administrator\Container\Container;
use Phoca\Component\Phocacart\Administrator\I18n\I18nHelper;

class Tag
{
    private static function getRelatedTable($type) {
        switch ($type) {
            case TagType::Tag:
            default:
                return '#__phocacart_tags_related';
            case TagType::Label:
                return '#__phocacart_taglabels_related';
        }
    }

    private static function getProductTags($type, $itemId, $select = 0, $checkPublish = 0) {
        $db = Container::getDbo();

        if ($select == 1) {
            $query = 'SELECT r.tag_id';
        } else if ($select == 2) {
            $query = 'SELECT a.id, ' . I18nHelper::sqlCoalesce(['alias']);
        } else {
            $query = 'SELECT a.id, ' . I18nHelper::sqlCoalesce(['title', 'alias']) . ', a.type, a.display_format, a.link_ext, a.link_cat, a.icon_class, a.params';
        }

        $query .= ' FROM #__phocacart_tags AS a'
            . ' LEFT JOIN ' . self::getRelatedTable($type) . ' AS r ON a.id = r.tag_id';

        $query .= I18nHelper::sqlJoin('#__phocacart_tags_i18n');
        $query .= ' WHERE a.type = ' . $type
            . ' AND r.item_id = ' . (int)$itemId;

        if ($checkPublish == 1) {
            $query .= ' AND a.published = 1';
        }

        $query .= ' ORDER BY a.id';
        $db->setQuery($query);
        if ($select == 1) {
            $tags = $db->loadColumn();
        } else {
            $tags = $db->loadObjectList();
        }

        return $tags;
    }

    private static function getSubmittedProductTags($type, $itemId) {
        $db    = Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class);
        $query = 'SELECT a.items_item';
        $query .= ' FROM #__phocacart_submit_items AS a'
            . ' WHERE a.id = ' . (int)$itemId;
        $db->setQuery($query);
        $items = $db->loadResult();

        if (!empty($items)) {
            $itemsA = json_decode($items, true);
            switch ($type) {
                case TagType::Tag:
                default:
                    $fieldName = 'tags';
                break;
                case TagType::Label:
                    $fieldName = 'taglabels';
                break;
            }

            if (isset($itemsA[$fieldName])) {
                return $itemsA[$fieldName];
            }
        }

        return [];
    }

    private static function getProductsTags($type, $cids) {
        $db = Factory::getContainer()->get('DatabaseDriver');
        if ($cids) {//cids is string separated by comma
            $query = 'SELECT r.tag_id FROM #__phocacart_tags AS a'
                . ' LEFT JOIN ' . self::getRelatedTable($type) . ' AS r ON a.id = r.tag_id'
                . ' WHERE a.type = ' . (int)$type
                . ' AND r.item_id IN (' . $cids . ')'
                . ' ORDER BY a.id';

            $db->setQuery($query);
            $tags = $db->loadColumn();
            $tags = array_unique($tags);

            return $tags;
        }

        return [];
    }

    /**
     * Standard Tags - are displayed at the bottom
     * @param int $itemId
     * @param number $select
     * @return mixed|void|mixed[]
     */
    public static function getTags($itemId, $select = 0, $checkPublish = 0) {
        return self::getProductTags(TagType::Tag, $itemId, $select, $checkPublish);
    }

    /*
     * TAGS (stored in submitted items) Field JFormFieldPhocaTagsSubmitItems
     */
    public static function getTagsSubmitItems($itemId) {
        return self::getSubmittedProductTags(TagType::Tag, $itemId);
    }

    public static function getTagsByIds($cids) {
        return self::getProductsTags(TagType::Tag, $cids);
    }

    /**
     * Labels - are displayed at the top
     * @param int $itemId
     * @param number $select
     * @return mixed|void|mixed[]
     */
    public static function getTagLabels($itemId, $select = 0, $checkPublish = 0) {
        return self::getProductTags(TagType::Label, $itemId, $select, $checkPublish);
    }

    /*
     * TAGLABELS (stored in submitted items) Field JFormFieldPhocaTaglabelsSubmitItems
     */
    public static function getTagLabelsSubmitItems($itemId) {
        return self::getSubmittedProductTags(TagType::Label, $itemId);
    }

    public static function getTagsLabelsByIds($cids) {
        return self::getProductsTags(TagType::Label, $cids);
    }

    /**
     * @param int $ordering
     * @param int $onlyAvailableProducts
     * @param int $type 0 ... tag, 1 ... label
     * @param string $lang
     * @return mixed
     */
    public static function getAllTags($ordering = 1, $onlyAvailableProducts = 0, $type = TagType::Tag, $lang = '', $filterProducts = array(), $limitCount = -1) {
        $wheres = [];
        $lefts  = [];

        $wheres[] = ' t.type = ' . (int)$type;

        $orderingText = Ordering::getOrderingText($ordering, 3);

        $columns = 't.id, t.type, t.count_products';
        /*if (I18nHelper::useI18n()) {
            $columns .= ', coalesce(i18n_t.title, t.title) as title, coalesce(i18n_t.alias, t.alias) as  alias';
        } else {
            $columns   .= ', t.title, t.alias';
        }*/

        $columns .= I18nHelper::sqlCoalesce(['title', 'alias'], 't', '', '', ',');

        $wheres[] = ' t.published = 1';

        $productTableAdded = 0;

        if ($onlyAvailableProducts == 1) {
            if ($lang != '' && $lang != '*') {
                $wheres[] = UtilsSettings::getLangQuery('p.language', $lang);
            }

            $lefts[]           = ' ' . self::getRelatedTable($type) . ' AS tr ON tr.tag_id = t.id';
            $lefts[]           = ' #__phocacart_products AS p ON tr.item_id = p.id';
            $productTableAdded = 1;
            $rules             = Product::getOnlyAvailableProductRules();
            $wheres            = array_merge($wheres, $rules['wheres']);
            $lefts             = array_merge($lefts, $rules['lefts']);

        } else {
            if ($lang != '' && $lang != '*') {
                $wheres[]          = UtilsSettings::getLangQuery('p.language', $lang);
                $lefts[]           = ' ' . self::getRelatedTable($type) . ' AS tr ON tr.tag_id = t.id';
                $lefts[]           = ' #__phocacart_products AS p ON tr.item_id = p.id';
                $productTableAdded = 1;
            }
        }

        if (!empty($filterProducts)) {
            $productIds = implode(',', $filterProducts);
            $wheres[]   = 'p.id IN (' . $productIds . ')';
            if ($productTableAdded == 0) {
                $lefts[] = ' ' . self::getRelatedTable($type) . ' AS tr ON tr.tag_id = t.id';
                $lefts[] = ' #__phocacart_products AS p ON tr.item_id = p.id';
            }
        }

        if ((int)$limitCount > -1) {
            $wheres[] = " t.count_products > " . (int)$limitCount;
        }


        $q = ' SELECT DISTINCT ' . $columns
            . ' FROM  #__phocacart_tags AS t'
            . (!empty($lefts) ? ' LEFT JOIN ' . implode(' LEFT JOIN ', $lefts) : '')
            . I18nHelper::sqlJoin('#__phocacart_tags_i18n', 't')
            . (!empty($wheres) ? ' WHERE ' . implode(' AND ', $wheres) : '')
            . ' ORDER BY ' . $orderingText;

        $db = Factory::getContainer()->get('DatabaseDriver');
        $db->setQuery($q);

        return $db->loadObjectList();
    }

    private static function storeProductTags($type, $tagsArray, $itemId) {
        if ((int)$itemId <= 0) {
            return;
        }

        $db    = Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class);
        $query = ' DELETE '
            . ' FROM ' . self::getRelatedTable($type)
            . ' WHERE item_id = ' . (int)$itemId;
        $db->setQuery($query);
        $db->execute();

        if ($tagsArray) {
            $values = [];
            foreach ($tagsArray as $v) {
                $values[] = ' (' . (int)$itemId . ', ' . (int)$v . ')';
            }

            $query = ' INSERT INTO ' . self::getRelatedTable($type) . ' (item_id, tag_id)'
                . ' VALUES ' . implode(',', $values);

            $db->setQuery($query);
            $db->execute();
        }
    }

    public static function storeTags($tagsArray, $itemId) {
        self::storeProductTags(TagType::Tag, $tagsArray, $itemId);
    }

    public static function storeTagLabels($tagsArray, $itemId) {
        self::storeProductTags(TagType::Label, $tagsArray, $itemId);
    }

    public static function getAllTagsList($order = 'id', $type = TagType::Tag) {
        $db    = Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class);
        $query = 'SELECT a.id AS value, a.title AS text'
            . ' FROM #__phocacart_tags AS a'
            . ' WHERE a.type =' . (int)$type
            . ' ORDER BY ' . $order;
        $db->setQuery($query);
        return $db->loadObjectList();
    }

    public static function getAllTagsSelectBox($name, $id, $activeArray, $javascript = null, $order = 'id', $type = TagType::Tag, $attributes = '') {
        return HTMLHelper::_('select.genericlist', self::getAllTagsList($order, $type), $name, $attributes, 'value', 'text', $activeArray, $id);
    }

    private static function renderTag(object $tag, bool $displayAsLabels = false): string
    {
        $class = ' ph-tag-' . $tag->alias;
        $style = '';
        if ($tag->params->get('background')) {
            $style .= 'background-color: ' . $tag->params->get('background') . ' !important;';
        }
        if ($tag->params->get('foreground')) {
            $style .= 'color: ' . $tag->params->get('foreground') . ' !important;';
        }
        if ($tag->params->get('class')) {
            $class .= ' ' . $tag->params->get('class');
        }
        $style = $style ? ' style="' . $style . '"' : '';

        if ($displayAsLabels) {
            $html = '<div class="ph-corner-icon-wrapper"><div class="ph-corner-icon ph-corner-icon-' . $tag->alias . $class . '"' . $style . '>';
        } else {
            $html = '<span class="' . RenderStyle::class('label.label-info') . $class . '"' . $style . '>';
        }

        $tagContent = htmlspecialchars($tag->title);

        if ($tag->display_format == 2) {
            if ($tag->icon_class != '') {
                $tagContent = '<span class="' . htmlspecialchars(strip_tags($tag->icon_class)) . '"></span>';
            } else {
                $tagContent = $tag->title;
            }
        } else if ($tag->display_format == 3) {
            if ($tag->icon_class != '') {
                $tagContent = '<span class="' . htmlspecialchars(strip_tags($tag->icon_class)) . '"></span>';
            }
            $tagContent .= $tag->title;
        }

        $tagsLinks = Utils::getComponentParameters()->get('tags_links', 0);
        if ($tagsLinks == 0) {
            $html .= $tagContent;
        } else if ($tagsLinks == 1) {
            if ($tag->link_ext) {
                $html .= '<a href="' . $tag->link_ext . '">' . $tagContent . '</a>';
            } else {
                $html .= $tagContent;
            }
        } else if ($tagsLinks == 2) {
            if ($tag->link_cat != '') {
                $category = PhocaCategory::getCategoryById($tag->link_cat);
                if ($category) {
                    $link  = PhocaRoute::getCategoryRoute($category->id, $category->alias);
                    $html .= '<a href="' . $link . '">' . $tagContent . '</a>';
                } else {
                    $html .= $tagContent;
                }
            } else {
                $html .= $tagContent;
            }
        } else if ($tagsLinks == 3) {
            $link = PhocaRoute::getItemsRoute();
            if ($displayAsLabels) {
                $link = $link . PhocaRoute::getItemsRouteSuffix('label', $tag->id, $tag->alias);
            } else {
                $link = $link . PhocaRoute::getItemsRouteSuffix('tag', $tag->id, $tag->alias);
            }

            $html .= '<a href="' . Route::_($link) . '">' . $tagContent . '</a>';
        }

        if ($displayAsLabels) {
            $html .= '</div></div>';
        } else {
            $html .= '</span>';
        }

        return $html;
    }

    /**
     *
     * @param int $itemId
     * @param number $types 0 ... nothing, 1 ... tags only, 2 ... labels only, 3 ... tags and labels
     * @return string
     */
    public static function getTagsRendered($itemId, $types = 0, $separator = '')
    {
        if ($types == 1) {
            // Only tags
            $tags = self::getTags($itemId, 0, 1);
        } else if ($types == 2) {
            // Only labels
            $tags = self::getTagLabels($itemId, 0, 1);
        } else if ($types == 3) {
            // Tags and Labels together (they can be displayed as labels in category/items view)
            $tags = array_merge(
                self::getTags($itemId, 0, 1),
                self::getTagLabels($itemId, 0, 1)
            );
        } else {
            return '';
        }

        $html = [];
        if (!empty($tags)) {
            foreach ($tags as $tag) {
                $tag->params = new Registry($tag->params);

                $html[] = self::renderTag($tag, $types == 2 || $types == 3);
            }
        }

        return implode($separator, $html);
    }


    public static function getTagType($type = TagType::Tag) {
        switch ($type) {
            case TagType::Label:
                return Text::_('COM_PHOCACART_LABEL');
            default:
                return Text::_('COM_PHOCACART_TAG');
        }
    }

    private static function getActiveItems($type, $ids, $ordering) {
        $db       = Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class);
        $o        = [];
        $wheres   = [];
        $ordering = Ordering::getOrderingText($ordering, 3);//t
        if ($ids) {
            $wheres[] = 't.id IN (' . $ids . ')';
            $wheres[] = 't.type = ' . (int)$type;
            /*$q = 'SELECT DISTINCT t.title, CONCAT(t.id, \'-\', t.alias) AS alias, \'tag\' AS parameteralias, \'tag\' AS parametertitle FROM #__phocacart_tags AS t'
              . (!empty($wheres) ? ' WHERE ' . implode(' AND ', $wheres) : '')
              . ' GROUP BY t.alias, t.title'
              . ' ORDER BY ' . $ordering;
      */
            // FULL GROUP BY GROUP_CONCAT(DISTINCT o.title) AS title
            $q = 'SELECT DISTINCT '
                . I18nHelper::sqlCoalesce(['alias'], 't', '', 'concatid') . ', '
                . I18nHelper::sqlCoalesce(['title'], 't') . ', ';

            if ($type == 1) {
                $q .= '\'label\' AS parameteralias, \'label\' AS parametertitle FROM #__phocacart_tags AS t';
            } else {
                $q .= '\'tag\' AS parameteralias, \'tag\' AS parametertitle FROM #__phocacart_tags AS t';
            }

            $q .= I18nHelper::sqlJoin('#__phocacart_tags_i18n', 't')
                . (!empty($wheres) ? ' WHERE ' . implode(' AND ', $wheres) : '')
                . ' GROUP BY t.alias, t.title'
                . ' ORDER BY ' . $ordering;

            $db->setQuery($q);
            $o = $db->loadAssocList();
        }
        return $o;
    }

    public static function getActiveTags($items, $ordering) {
        return self::getActiveItems(TagType::Tag, $items, $ordering);
    }

    public static function getActiveLabels($items, $ordering) {
        return self::getActiveItems(TagType::Label, $items, $ordering);
    }

    public static function deleteTagsLabelsRelated(array $ids): bool
    {
        $db = Factory::getContainer()->get(DatabaseInterface::class);

        // The id of tags and labels is unique for both so we can delete IDs from both tables without asking their type
        $resultTag = false;

        $query = $db->getQuery(true)
            ->delete('#__phocacart_tags_related')
            ->whereIn($db->quoteName('tag_id'), $ids);

        $db->setQuery($query);
        if ($db->execute()) {
            $resultTag = true;
        }

        $resultLabel = false;

        $query = $db->getQuery(true)
            ->delete('#__phocacart_taglabels_related')
            ->whereIn($db->quoteName('tag_id'), $ids);

        $db->setQuery($query);
        if ($db->execute()) {
            $resultLabel = true;
        }
        if ($resultTag && $resultLabel) {
            return true;
        } else {
            return false;
        }
    }
}
