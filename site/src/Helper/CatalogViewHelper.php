<?php
/* @package Joomla
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */
namespace Phoca\Component\Phocacart\Site\Helper;

defined('_JEXEC') or die();

use Joomla\Registry\Registry;
use Phoca\Component\Phocacart\Administrator\Access\AccessRights;
use Phoca\Component\Phocacart\Administrator\Text\Text as PhocaText;

/**
 * Builds the shared configuration for Category and Items catalog views.
 */
class CatalogViewHelper
{
    /**
     * Get shared catalog settings and access flags.
     *
     * @param   Registry  $params      Component view parameters.
     * @param   string    $view        Catalog view name: category or items.
     * @param   int       $categoryId  Current category ID.
     * @param   int       $limitStart  Current pagination offset.
     * @param   int       $ajax        Whether this is a raw AJAX view.
     *
     * @return array
     */
    public static function getSharedOptions(Registry $params, string $view, int $categoryId, int $limitStart, int $ajax): array
    {
        $options = [
            'categoryid'                    => $categoryId,
            'limitstart'                    => $limitStart,
            'ajax'                          => $ajax,
            'view'                          => $view,
            $view . '_layout_plugin'        => $params->get($view . '_layout_plugin', ''),
            'display_new'                   => $params->get('display_new', 0),
            'cart_metakey'                  => $params->get('cart_metakey', ''),
            'cart_metadesc'                 => $params->get('cart_metadesc', ''),
            'cv_display_description'        => $params->get('cv_display_description', 1),
            'image_width_cat'               => $params->get('image_width_cat', ''),
            'image_height_cat'              => $params->get('image_height_cat', ''),
            'columns_cat'                   => $params->get('columns_cat', 3),
            'columns_cat_mobile'            => $params->get('columns_cat_mobile', 1),
            'enable_social'                 => $params->get('enable_social', 0),
            'display_back'                  => $params->get('display_back', 3),
            'display_compare'               => $params->get('display_compare', 0),
            'display_wishlist'              => $params->get('display_wishlist', 0),
            'display_quickview'             => $params->get('display_quickview', 0),
            'display_addtocart_icon'        => $params->get('display_addtocart_icon', 0),
            'fade_in_action_icons'          => $params->get('fade_in_action_icons', 0),
            'category_addtocart'            => $params->get('category_addtocart', 1),
            'dynamic_change_image'          => $params->get('dynamic_change_image', 0),
            'dynamic_change_price'          => $params->get('dynamic_change_price', 0),
            'dynamic_change_stock'          => $params->get('dynamic_change_stock', 0),
            'dynamic_change_id'             => $params->get('dynamic_change_id', 0),
            'remove_select_option_attribute'=> $params->get('remove_select_option_attribute', 1),
            'add_compare_method'            => $params->get('add_compare_method', 2),
            'add_wishlist_method'           => $params->get('add_wishlist_method', 2),
            'display_addtocart'             => $params->get('display_addtocart', 1),
            'display_star_rating'           => $params->get('display_star_rating', 0),
            'add_cart_method'               => $params->get('add_cart_method', 2),
            'hide_attributes_category'      => $params->get('hide_attributes_category', 1),
            'hide_attributes'               => $params->get('hide_attributes', 0),
            'display_stock_status'          => $params->get('display_stock_status', 1),
            'hide_add_to_cart_stock'        => $params->get('hide_add_to_cart_stock', 0),
            'zero_attribute_price'          => $params->get('zero_attribute_price', 1),
            'hide_add_to_cart_zero_price'   => $params->get('hide_add_to_cart_zero_price', 0),
            'category_askquestion'          => $params->get('category_askquestion', 0),
            'popup_askquestion'             => $params->get('popup_askquestion', 1),
            'display_view_product_button'   => $params->get('display_view_product_button', 1),
            'product_name_link'             => $params->get('product_name_link', 0),
            'switch_image_category_items'   => $params->get('switch_image_category_items', 0),
            'lazy_load_category_items'      => $params->get('lazy_load_category_items', 2),
            'lazy_load_categories'          => $params->get('lazy_load_categories', 2),
            'medium_image_width'            => $params->get('medium_image_width', 300),
            'medium_image_height'           => $params->get('medium_image_height', 200),
            'display_webp_images'           => $params->get('display_webp_images', 0),
            'category_display_labels'       => $params->get('category_display_labels', 2),
            'category_display_tags'         => $params->get('category_display_tags', 0),
            'category_display_manufacturer'=> $params->get('category_display_manufacturer', 0),
            'manufacturer_alias'            => $params->get('manufacturer_alias', 'manufacturer'),
            'show_pagination'               => $params->get('show_pagination'),
            'show_pagination_top'           => $params->get('show_pagination_top', 1),
            'display_item_ordering'         => $params->get('display_item_ordering'),
            'display_item_ordering_top'     => $params->get('display_item_ordering_top', 1),
            'show_pagination_limit'         => $params->get('show_pagination_limit'),
            'show_pagination_limit_top'     => $params->get('show_pagination_limit_top', 1),
            'ajax_pagination_category'      => $params->get('ajax_pagination_category', 0),
            'display_pagination_labels'     => $params->get('display_pagination_labels', 1),
            'show_switch_layout_type'       => $params->get('show_switch_layout_type', 1),
        ];

        $manufacturerAlias = $options['manufacturer_alias'];
        $options['manufacturer_alias'] = $manufacturerAlias != ''
            ? trim(PhocaText::filterValue($manufacturerAlias, 'alphanumeric'))
            : 'manufacturer';

        $rights = new AccessRights();
        $options['can_display_price'] = $rights->canDisplayPrice();
        $options['can_display_addtocart'] = $rights->canDisplayAddtocart();
        $options['can_display_attributes'] = $rights->canDisplayAttributes();

        if (!$options['can_display_addtocart']) {
            $options['category_addtocart'] = 0;
            $options['display_addtocart_icon'] = 0;
        }

        if (!$options['can_display_attributes']) {
            $options['hide_attributes_category'] = 1;
        }

        $options['display_action_icons'] = (
            $options['display_compare'] != 0
            || $options['display_wishlist'] != 0
            || $options['display_quickview'] != 0
            || $options['display_addtocart_icon'] != 0
        ) ? 1 : 0;
        $options['class_row_flex'] = $params->get('equal_height', 1) == 1 ? 'ph-row-flex' : '';
        $options['class_fade_in_action_icons'] = $options['fade_in_action_icons'] == 1 ? 'b-thumbnail' : '';
        $options['class_lazyload'] = $options['lazy_load_category_items'] == 1 ? 'ph-lazyload' : '';
        $options['tag_separator'] = $params->get('tag_separator', ' ');

        return $options;
    }
}
