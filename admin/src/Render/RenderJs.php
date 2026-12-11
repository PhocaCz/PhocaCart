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
namespace Phoca\Component\Phocacart\Administrator\Render;



defined('_JEXEC') or die();

use Phoca\Component\Phocacart\Administrator\Price\Price;
use Phoca\Component\Phocacart\Administrator\Render\RenderIcon;
use Phoca\Component\Phocacart\Administrator\Render\RenderMedia;
use Phoca\Component\Phocacart\Administrator\Render\RenderStyle;
use Phoca\Component\Phocacart\Administrator\Utils\Utils;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Factory;

final class RenderJs
{
    private function __construct() { }

    private static function addFrontendScriptOptions(array $vars = [], array $params = []) {
        RenderMedia::getInstance('main');

        $document = Factory::getDocument();
        $wa = $document->getWebAssetManager();
        $wa->useScript('com_phocacart.phocacart');
        $wa->useScript('com_phocacart.phocacartrequest');

        if ($vars !== []) {
            $document->addScriptOptions('phVarsPC', $vars, true);
        }

        if ($params !== []) {
            $document->addScriptOptions('phParamsPC', $params, true);
        }
    }


    public static function renderAjaxAddToCart() {
        $paramsC = Utils::getComponentParameters();
        $add_cart_method = (int)$paramsC->get('add_cart_method', 2);

        $task = 'checkout.add';
        $class = '.phItemCartBox';
        $cView = (int)Utils::isView('checkout');

        if (Utils::isView('pos')) {
            $task = 'pos.add';
            $add_cart_method = 1;
            $cView = 0;
            $class = '.phPosCartBox';
        }

        if ($add_cart_method <= 0) {
            return false;
        }

        $urlAjax = Route::_('index.php?option=com_phocacart&task=' . $task . '&format=json&' . Session::getFormToken() . '=1&checkoutview=' . $cView, true);
        self::addFrontendScriptOptions(
            ['urlAddToCart' => $urlAjax],
            [
                'addToCartMethod' => $add_cart_method,
                'isCheckoutView' => $cView,
                'addToCartClass' => $class,
            ]
        );
    }

    public static function renderAjaxUpdateCart() {
        $paramsC = Utils::getComponentParameters();
        $add_cart_method = (int)$paramsC->get('add_cart_method', 2);

        $task = 'checkout.update';
        $class = '.phCheckoutCartBox';
        $cView = (int)Utils::isView('checkout');

        if (Utils::isView('pos')) {
            $task = 'pos.update';
            $add_cart_method = 1;
            $cView = 0;
            $class = '.phPosCartBox';
        }

        $urlAjax = Route::_('index.php?option=com_phocacart&task=' . $task . '&format=json&' . Session::getFormToken() . '=1&checkoutview=' . $cView);
        self::addFrontendScriptOptions(
            ['urlUpdateCart' => $urlAjax],
            [
                'updateCartMethod' => $add_cart_method,
                'isCheckoutView' => $cView,
                'updateCartClass' => $class,
            ]
        );
    }

    public static function renderAjaxAddToCompare() {
        $paramsC = Utils::getComponentParameters();
        $add_compare_method = (int)$paramsC->get('add_compare_method', 2);
        if ($add_compare_method <= 0) {
            return false;
        }

        $app = Factory::getApplication();
        $view = $app->getInput()->get('view', '');
        $option = $app->getInput()->get('option', '');
        $cView = (int)($option === 'com_phocacart' && $view === 'comparison');
        $urlAjax = Route::_('index.php?option=com_phocacart&task=comparison.add&format=json&' . Session::getFormToken() . '=1&comparisonview=' . $cView);

        self::addFrontendScriptOptions(
            ['urlAddToCompare' => $urlAjax],
            [
                'addCompareMethod' => $add_compare_method,
                'isComparisonView' => $cView,
            ]
        );
    }

    public static function renderAjaxRemoveFromCompare() {
        $paramsC = Utils::getComponentParameters();
        $add_compare_method = (int)$paramsC->get('add_compare_method', 2);
        if ($add_compare_method <= 0) {
            return false;
        }

        $app = Factory::getApplication();
        $view = $app->getInput()->get('view', '');
        $option = $app->getInput()->get('option', '');
        $cView = (int)($option === 'com_phocacart' && $view === 'comparison');
        $urlAjax = Route::_('index.php?option=com_phocacart&task=comparison.remove&format=json&' . Session::getFormToken() . '=1&comparisonview=' . $cView);

        self::addFrontendScriptOptions(
            ['urlRemoveFromCompare' => $urlAjax],
            [
                'addCompareMethod' => $add_compare_method,
                'isComparisonView' => $cView,
            ]
        );
    }

    public static function renderAjaxAddToWishList() {
        $paramsC = Utils::getComponentParameters();
        $add_wishlist_method = (int)$paramsC->get('add_wishlist_method', 2);
        if ($add_wishlist_method <= 0) {
            return false;
        }

        $app = Factory::getApplication();
        $view = $app->getInput()->get('view', '');
        $option = $app->getInput()->get('option', '');
        $wView = (int)($option === 'com_phocacart' && $view === 'wishlist');
        $urlAjax = Route::_('index.php?option=com_phocacart&task=wishlist.add&format=json&' . Session::getFormToken() . '=1&wishlistview=' . $wView);

        self::addFrontendScriptOptions(
            ['urlAddToWishList' => $urlAjax],
            [
                'addWishlistMethod' => $add_wishlist_method,
                'isWishlistView' => $wView,
            ]
        );
    }

    public static function renderAjaxRemoveFromWishList() {
        $paramsC = Utils::getComponentParameters();
        $add_wishlist_method = (int)$paramsC->get('add_wishlist_method', 2);
        if ($add_wishlist_method <= 0) {
            return false;
        }

        $app = Factory::getApplication();
        $view = $app->getInput()->get('view', '');
        $option = $app->getInput()->get('option', '');
        $wView = (int)($option === 'com_phocacart' && $view === 'wishlist');
        $urlAjax = Route::_('index.php?option=com_phocacart&task=wishlist.remove&format=json&' . Session::getFormToken() . '=1&wishlistview=' . $wView);

        self::addFrontendScriptOptions(
            ['urlRemoveFromWishList' => $urlAjax],
            [
                'addWishlistMethod' => $add_wishlist_method,
                'isWishlistView' => $wView,
            ]
        );
    }

    public static function renderAjaxQuickViewBox($options = array()) {
        $paramsC = Utils::getComponentParameters();
        $quantity_input_spinner = (int)$paramsC->get('quantity_input_spinner', 0);

        RenderMedia::getInstance('main')->loadPhocaAttribute(1);
        $urlAjax = Route::_('index.php?test=tes&option=com_phocacart&view=item&format=json&tmpl=component&' . Session::getFormToken() . '=1');

        self::addFrontendScriptOptions(
            ['urlQuickView' => $urlAjax],
            ['quantityInputSpinner' => $quantity_input_spinner]
        );
    }

    /*
     * Change Price, Stock, ID (EAN, SKU, ...)
     * select box (standard, image, color)
     * check box
     */
   /* public static function renderAjaxChangeProductDataByOptions($id = 0, $typeView = '', $class = '') {

        $paramsC = Utils::getComponentParameters();
        $dynamic_change_price   = $paramsC->get('dynamic_change_price', 0);
        $dynamic_change_stock   = $paramsC->get('dynamic_change_stock', 0);
        $dynamic_change_id   = $paramsC->get('dynamic_change_id', 0);
        $theme                  = $paramsC->get('theme', 'bs3');

        if ($dynamic_change_price == 0 && $dynamic_change_stock == 0 && $dynamic_change_id == 0) {
            return false;
        }


        $urlAjax = Uri::base(true) . '/index.php?option=com_phocacart&task=checkout.changedatabox&format=json&' . Session::getFormToken() . '=1';

        $s = [];
        $s[] = 'function phAjaxChangeData' . $typeView . '(phProductId, phDataA1, phDataA2){';
        $s[] = '	var phUrl 	= "' . $urlAjax . '";';
        $s[] = '	var phOptions = [];';
        $s[] = '	phOptions["id"] = phProductId;';
         $s[] = '	phOptions["id_item_price"] = "#phItemPriceBox' . $typeView . '" + phProductId;';
         $s[] = '	phOptions["id_item_stock"] = "#phItemStockBox' . $typeView . '" + phProductId;';
         $s[] = '	phOptions["id_item_id"] = "#phItemIdBox' . $typeView . '" + phProductId;';
         $s[] = '	phOptions["product_add_to_cart_item"] 		= ".phProductAddToCart' . $typeView . '" + phProductId;';// display or hide add to cart button
         $s[] = '	phOptions["product_add_to_cart_item_icon"] 	= ".phProductAddToCartIcon' . $typeView . '" + phProductId;';// display or hide add to cart icon
        $s[] = '	phOptions["view"] = ' . (int)$typeView . ';';
         $s[] = '	phOptions["method_price"]  = ' . (int)$dynamic_change_price . ';';
         $s[] = '	phOptions["method_stock"]  = ' . (int)$dynamic_change_stock . ';';
         $s[] = '	phOptions["method_id"]  = ' . (int)$dynamic_change_id . ';';
        $s[] = '	phOptions["task"]  = "change";';
         $s[] = '	phOptions["type"]  = "changedata";';
        $s[] = '	phOptions["class"]  = "' . $class . '";';
        $s[] = '	var phData 	= \'id=\'+ phOptions["id"] +\'&\'+ phDataA1 +\'&\'+ phDataA2 +\'&\'+\'class=\'+ phOptions["class"] +\'&\'+\'typeview=\'+ phOptions["view"];';
        $s[] = '	phDoRequestMethods(phUrl, phData, phOptions);';
        $s[] = '}';
        $s[] = ' ';



        $s[] = 'j Query(document).ready(function(){  ';
      /*  $s[] = '    var phSelectboxA             =  "select.phj' . $typeView . '.phjProductAttribute";';
        $s[] = '    var phSelectboxASelected    =  phSelectboxA + ":selected";';
        $s[] = '	j Query(document).on(\'change\', phSelectboxA, function(e){ ';// Select Box
        //$s[] = '		j Query(this).off("change");';

        $s[] = '		var phTypeView = j Query(this).data(\'type-view\');';
        $s[] = '		var phProductId = j Query(this).data(\'product-id\');';
        $s[] = '		var phProductGroup = \'.phjAddToCartV' . $typeView . 'P\' + phProductId;';
        $s[] = '		var phDataA1 = j Query(phProductGroup).find(\'select\').serialize();';// All Selects
        $s[] = '		var phDataA2 = j Query(phProductGroup).find(\':checkbox\').serialize();';// All Checkboxes
        $s[] = '		phAjaxChangeData' . $typeView . '(phProductId, phDataA1, phDataA2);';// If REQUIRED, don't allow to untick image or color "select box" - see j Query.phocaattribute.js
        $s[] = '	})';*/

        // Checkbox
        // Unfortunately, we cannot run event:
        // 1. CHANGE - because of Bootstrap toogle button, this will run 3x ajax (checkbox is hidden and changes when clicking on button)
        // 2. CLICK directly on checkbox as if Bootstrap toogle button is use, clicked will be icon not the checkbox
        // So we run click on div box over the checkbox which works and don't run ajax 3x
        //$s[] = '	j Query(document).on(\'change\', \'.ph-checkbox-attribute.phj'.$typeView.'.phjProductAttribute :checkbox\', function(){';
        //$s[] = '	j Query(document).on(\'click\', \'#phItemPriceBoxForm .ph-checkbox-attribute.ph-item-input-set-attributes\', function(){';

      /*  $s[] = '    var phCheckboxA             =  ".ph-checkbox-attribute.phj' . $typeView . '.phjProductAttribute"';
       // $s[] = '    var phCheckboxAInputChecked =  phCheckboxA + " input:checked"';
        $s[] = '	j Query(document).on(\'click\', phCheckboxA, function(e){';
        $s[] = '        if (e.target.tagName.toUpperCase() === "LABEL") { return;}';// Prevent from twice running
        if ($theme == 'bs4') {
            $s[] = '        if (e.target.tagName.toUpperCase() === "SPAN" || e.target.tagName.toUpperCase() === "IMG") { return;}';// Prevent from twice running
        }
        $s[] = '		var phProductId = j Query(this).data(\'product-id\');';
        $s[] = '		var phTypeView = j Query(this).data(\'type-view\');';
        $s[] = '		var phProductGroup = \'.phjAddToCartV' . $typeView . 'P\' + phProductId;';
        $s[] = '		var phDataA1 = j Query(phProductGroup).find(\'select\').serialize();';// All Selects
        $s[] = '		var phDataA2 = j Query(phProductGroup).find(\':checkbox\').serialize();';// All Checkboxes

        // If REQUIRED, don't allow to untick all checkboxes
        $s[] = '		var phRequired = j Query(this).data("required");';
        $s[] = '        var phCheckboxAInputChecked =  "#" + j Query(this).attr("id") + " input:checked"';
        $s[] = '        var phACheckedLength = j Query(phCheckboxAInputChecked).length;';

        $s[] = '        if (phACheckedLength == 0) {';
        $s[] = '            var phThisLabel = j Query(e.target).parent();';// Bootstrap checkboxes - colors, images
        $s[] = '            phThisLabel.addClass("active");';// Bootstrap checkboxes - colors, images
        $s[] = '            e.preventDefault();';
        $s[] = '            return false;';
        $s[] = '        }';

        $s[] = '		phAjaxChangeData' . $typeView . '(phProductId, phDataA1, phDataA2);';
        $s[] = '	})';*/

        // Change the price on time view when site is initialized
        // Because some parameters can be selected as default
        // Automatically start only in item view, not in category or another view
        /*if ($option == 'com_phocacart' && $view == 'item') {
            //$s[] = '		var phProductId = j Query(\'.phjItemAttribute\').data(\'product-id\')';
            $s[] = '		var phDataA1 = j Query("select.phjItemAttribute").serialize();';
            $s[] = '		var phDataA2 = j Query(".ph-checkbox-attribute.phjItemAttribute :checkbox").serialize();';
            $s[] = '		var phpDataA = phDataA1 +\'&\'+ phDataA2;';
            $s[] = '		phAjaxChangePrice'.$typeView.'('.(int)$id.');';
        }*/
/*
        $s[] = '})';
        $s[] = ' ';
        Factory::getDocument()->addScriptDeclaration(implode("\n", $s));
    }*/


    /*
     * Change Price
     * select box (standard, image, color)
     * check box
     *//*
    public static function renderAjaxChangeProductPriceByOptions($id = 0, $typeView = '', $class = '') {

        $paramsC = Utils::getComponentParameters();
        $dynamic_change_price   = $paramsC->get('dynamic_change_price', 0);
        $theme                  = $paramsC->get('theme', 'bs3');

        if ($dynamic_change_price == 0) {
            return false;
        }


        $urlAjax = Uri::base(true) . '/index.php?option=com_phocacart&task=checkout.changepricebox&format=json&' . Session::getFormToken() . '=1';

        $s = [];
        $s[] = 'function phAjaxChangePrice' . $typeView . '(phProductId, phDataA1, phDataA2){';
        $s[] = '	var phUrl 	= "' . $urlAjax . '";';
        $s[] = '	var phOptions = [];';
        $s[] = '	phOptions["id"] = phProductId;';
        $s[] = '	phOptions["id_item"] = "#phItemPriceBox' . $typeView . '" + phProductId;';
        $s[] = '	phOptions["view"] = ' . (int)$typeView . ';';
        $s[] = '	phOptions["method"]  = ' . (int)$dynamic_change_price . ';';
        $s[] = '	phOptions["task"]  = "change";';
        $s[] = '	phOptions["type"]  = "changeprice";';
        $s[] = '	phOptions["class"]  = "' . $class . '";';
        $s[] = '	var phData 	= \'id=\'+ phOptions["id"] +\'&\'+ phDataA1 +\'&\'+ phDataA2 +\'&\'+\'class=\'+ phOptions["class"] +\'&\'+\'typeview=\'+ phOptions["view"];';
        $s[] = '	phDoRequestMethods(phUrl, phData, phOptions);';
        $s[] = '}';
        $s[] = ' ';


       /* $s[] = '	j Query.ajax({';
        $s[] = '		type: "POST",';
        $s[] = '		url: phUrl,';
        $s[] = '		async: "false",';
        $s[] = '		cache: "false",';
        $s[] = '		data: phData,';
        $s[] = '		dataType:"JSON",';
        $s[] = '		success: function(data){';
        $s[] = '			if (data.status == 1){';
        $s[] = '				j Query(phIdItem).html(data.item);';
        $s[] = '		   } else {';// Don't change the price box, don't render any error message
        $s[] = '			  }';
        $s[] = '		}';
        $s[] = '	})';
        $s[] = '}';
        $s[] = ' ';*//*


        $s[] = 'j Query(document).ready(function(){  ';
        $s[] = '    var phSelectboxA             =  "select.phj' . $typeView . '.phjProductAttribute";';
        $s[] = '    var phSelectboxASelected    =  phSelectboxA + ":selected";';

        $s[] = '	j Query(document).on(\'change\', phSelectboxA, function(e){ ';// Select Box

        //$s[] = '		j Query(this).off("change");';
        $s[] = '		var phProductId = j Query(this).data(\'product-id\');';
        $s[] = '		var phProductGroup = \'.phjAddToCartV' . $typeView . 'P\' + phProductId;';
        $s[] = '		var phDataA1 = j Query(phProductGroup).find(\'select\').serialize();';// All Selects
        $s[] = '		var phDataA2 = j Query(phProductGroup).find(\':checkbox\').serialize();';// All Checkboxes
        $s[] = '		phAjaxChangePrice' . $typeView . '(phProductId, phDataA1, phDataA2);';// If REQUIRED, don't allow to untick image or color "select box" - see j Query.phocaattribute.js
        $s[] = '	})';

        // Checkbox
        // Unfortunately, we cannot run event:
        // 1. CHANGE - because of Bootstrap toogle button, this will run 3x ajax (checkbox is hidden and changes when clicking on button)
        // 2. CLICK directly on checkbox as if Bootstrap toogle button is use, clicked will be icon not the checkbox
        // So we run click on div box over the checkbox which works and don't run ajax 3x
        //$s[] = '	j Query(document).on(\'change\', \'.ph-checkbox-attribute.phj'.$typeView.'.phjProductAttribute :checkbox\', function(){';
        //$s[] = '	j Query(document).on(\'click\', \'#phItemPriceBoxForm .ph-checkbox-attribute.ph-item-input-set-attributes\', function(){';

        $s[] = '    var phCheckboxA             =  ".ph-checkbox-attribute.phj' . $typeView . '.phjProductAttribute"';
       // $s[] = '    var phCheckboxAInputChecked =  phCheckboxA + " input:checked"';
        $s[] = '	j Query(document).on(\'click\', phCheckboxA, function(e){';
        $s[] = '        if (e.target.tagName.toUpperCase() === "LABEL") { return;}';// Prevent from twice running
        if ($theme == 'bs4') {
            $s[] = '        if (e.target.tagName.toUpperCase() === "SPAN" || e.target.tagName.toUpperCase() === "IMG") { return;}';// Prevent from twice running
        }
        $s[] = '		var phProductId = j Query(this).data(\'product-id\');';
        $s[] = '		var phProductGroup = \'.phjAddToCartV' . $typeView . 'P\' + phProductId;';
        $s[] = '		var phDataA1 = j Query(phProductGroup).find(\'select\').serialize();';// All Selects
        $s[] = '		var phDataA2 = j Query(phProductGroup).find(\':checkbox\').serialize();';// All Checkboxes

        // If REQUIRED, don't allow to untick all checkboxes
        $s[] = '		var phRequired = j Query(this).data("required");';
        $s[] = '        var phCheckboxAInputChecked =  "#" + j Query(this).attr("id") + " input:checked"';
        $s[] = '        var phACheckedLength = j Query(phCheckboxAInputChecked).length;';

        $s[] = '        if (phACheckedLength == 0) {';
        $s[] = '            var phThisLabel = j Query(e.target).parent();';// Bootstrap checkboxes - colors, images
        $s[] = '            phThisLabel.addClass("active");';// Bootstrap checkboxes - colors, images
        $s[] = '            e.preventDefault();';
        $s[] = '            return false;';
        $s[] = '        }';

        $s[] = '		phAjaxChangePrice' . $typeView . '(phProductId, phDataA1, phDataA2);';
        $s[] = '	})';

        // Change the price on time view when site is initialized
        // Because some parameters can be selected as default
        // Automatically start only in item view, not in category or another view
        /*if ($option == 'com_phocacart' && $view == 'item') {
            //$s[] = '		var phProductId = j Query(\'.phjItemAttribute\').data(\'product-id\')';
            $s[] = '		var phDataA1 = j Query("select.phjItemAttribute").serialize();';
            $s[] = '		var phDataA2 = j Query(".ph-checkbox-attribute.phjItemAttribute :checkbox").serialize();';
            $s[] = '		var phpDataA = phDataA1 +\'&\'+ phDataA2;';
            $s[] = '		phAjaxChangePrice'.$typeView.'('.(int)$id.');';
        }*//*

        $s[] = '})';
        $s[] = ' ';
        Factory::getDocument()->addScriptDeclaration(implode("\n", $s));
    }*/

    /*
     * Change ID (SKU, EAN, ...)
     * select box (standard, image, color)
     * check box
     *//*
    public static function renderAjaxChangeProductIdByOptions($id = 0, $typeView = '', $class = '') {

        $paramsC = Utils::getComponentParameters();
        $dynamic_change_id      = $paramsC->get('dynamic_change_id', 0);
        $theme                  = $paramsC->get('theme', 'bs3');

        if ($dynamic_change_id == 0) {
            return false;
        }


        $urlAjax = Uri::base(true) . '/index.php?option=com_phocacart&task=checkout.changeidbox&format=json&' . Session::getFormToken() . '=1';

        $s = [];
        $s[] = 'function phAjaxChangeId' . $typeView . '(phProductId, phDataA1, phDataA2){';
        $s[] = '	var phUrl 	= "' . $urlAjax . '";';
        $s[] = '	var phOptions = [];';
        $s[] = '	phOptions["id"] = phProductId;';
        $s[] = '	phOptions["id_item"] = "#phItemIdBox' . $typeView . '" + phProductId;';
        $s[] = '	phOptions["view"] = ' . (int)$typeView . ';';
        $s[] = '	phOptions["method"]  = ' . (int)$dynamic_change_id . ';';
        $s[] = '	phOptions["task"]  = "change";';
        $s[] = '	phOptions["type"]  = "changeid";';
        $s[] = '	phOptions["class"]  = "' . $class . '";';
        $s[] = '	var phData 	= \'id=\'+ phOptions["id"] +\'&\'+ phDataA1 +\'&\'+ phDataA2 +\'&\'+\'class=\'+ phOptions["class"] +\'&\'+\'typeview=\'+ phOptions["view"];';
        $s[] = '	phDoRequestMethods(phUrl, phData, phOptions);';
        $s[] = '}';
        $s[] = ' ';

        $s[] = 'j Query(document).ready(function(){  ';
        $s[] = '    var phSelectboxA             =  "select.phj' . $typeView . '.phjProductAttribute";';
        $s[] = '    var phSelectboxASelected    =  phSelectboxA + ":selected";';
        $s[] = '	j Query(document).on(\'change\', phSelectboxA, function(e){ ';// Select Box
        //$s[] = '		j Query(this).off("change");';
        $s[] = '		var phProductId = j Query(this).data(\'product-id\');';
        $s[] = '		var phProductGroup = \'.phjAddToCartV' . $typeView . 'P\' + phProductId;';
        $s[] = '		var phDataA1 = j Query(phProductGroup).find(\'select\').serialize();';// All Selects
        $s[] = '		var phDataA2 = j Query(phProductGroup).find(\':checkbox\').serialize();';// All Checkboxes
        $s[] = '		phAjaxChangeId' . $typeView . '(phProductId, phDataA1, phDataA2);';// If REQUIRED, don't allow to untick image or color "select box" - see j Query.phocaattribute.js
        $s[] = '	})';

        // Checkbox
        // Unfortunately, we cannot run event:
        // 1. CHANGE - because of Bootstrap toogle button, this will run 3x ajax (checkbox is hidden and changes when clicking on button)
        // 2. CLICK directly on checkbox as if Bootstrap toogle button is use, clicked will be icon not the checkbox
        // So we run click on div box over the checkbox which works and don't run ajax 3x
        //$s[] = '	j Query(document).on(\'change\', \'.ph-checkbox-attribute.phj'.$typeView.'.phjProductAttribute :checkbox\', function(){';
        //$s[] = '	j Query(document).on(\'click\', \'#phItemPriceBoxForm .ph-checkbox-attribute.ph-item-input-set-attributes\', function(){';

        $s[] = '    var phCheckboxA             =  ".ph-checkbox-attribute.phj' . $typeView . '.phjProductAttribute"';
       // $s[] = '    var phCheckboxAInputChecked =  phCheckboxA + " input:checked"';
        $s[] = '	j Query(document).on(\'click\', phCheckboxA, function(e){';
        $s[] = '        if (e.target.tagName.toUpperCase() === "LABEL") { return;}';// Prevent from twice running
        if ($theme == 'bs4') {
            $s[] = '        if (e.target.tagName.toUpperCase() === "SPAN" || e.target.tagName.toUpperCase() === "IMG") { return;}';// Prevent from twice running
        }
        $s[] = '		var phProductId = j Query(this).data(\'product-id\');';
        $s[] = '		var phProductGroup = \'.phjAddToCartV' . $typeView . 'P\' + phProductId;';
        $s[] = '		var phDataA1 = j Query(phProductGroup).find(\'select\').serialize();';// All Selects
        $s[] = '		var phDataA2 = j Query(phProductGroup).find(\':checkbox\').serialize();';// All Checkboxes

        // If REQUIRED, don't allow to untick all checkboxes
        $s[] = '		var phRequired = j Query(this).data("required");';
        $s[] = '        var phCheckboxAInputChecked =  "#" + j Query(this).attr("id") + " input:checked"';
        $s[] = '        var phACheckedLength = j Query(phCheckboxAInputChecked).length;';

        $s[] = '        if (phACheckedLength == 0) {';
        $s[] = '            var phThisLabel = j Query(e.target).parent();';// Bootstrap checkboxes - colors, images
        $s[] = '            phThisLabel.addClass("active");';// Bootstrap checkboxes - colors, images
        $s[] = '            e.preventDefault();';
        $s[] = '            return false;';
        $s[] = '        }';

        $s[] = '		phAjaxChangeId' . $typeView . '(phProductId, phDataA1, phDataA2);';
        $s[] = '	})';

        // Change the price on time view when site is initialized
        // Because some parameters can be selected as default
        // Automatically start only in item view, not in category or another view
        /*if ($option == 'com_phocacart' && $view == 'item') {
            //$s[] = '		var phProductId = j Query(\'.phjItemAttribute\').data(\'product-id\')';
            $s[] = '		var phDataA1 = j Query("select.phjItemAttribute").serialize();';
            $s[] = '		var phDataA2 = j Query(".ph-checkbox-attribute.phjItemAttribute :checkbox").serialize();';
            $s[] = '		var phpDataA = phDataA1 +\'&\'+ phDataA2;';
            $s[] = '		phAjaxChangePrice'.$typeView.'('.(int)$id.');';
        }*//*

        $s[] = '})';
        $s[] = ' ';
        Factory::getDocument()->addScriptDeclaration(implode("\n", $s));
    }*/


    /*
     * Change Stock
     * select box (standard, image, color)
     * check box
     *//*
    public static function renderAjaxChangeProductStockByOptions($id = 0, $typeView = '', $class = '') {

        $paramsC                = Utils::getComponentParameters();
        $dynamic_change_stock   = $paramsC->get('dynamic_change_stock', 0);
        $hide_add_to_cart_stock = $paramsC->get('hide_add_to_cart_stock', 0);
        $theme                  = $paramsC->get('theme', 'bs3');

        if ($dynamic_change_stock == 0) {
            return false;
        }

        $urlAjax = Uri::base(true) . '/index.php?option=com_phocacart&task=checkout.changestockbox&format=json&' . Session::getFormToken() . '=1';

       /* $s[] = ' ';
        $s[] = '/* Function phAjaxChangeStock *//* ';
        $s[] = 'function phAjaxChangeStock' . $typeView . '(phProductId, phDataA1, phDataA2){';
        $s[] = '	var phUrl 					= "' . $urlAjax . '";';
        $s[] = '	var phId 					= phProductId;' . "\n";
        $s[] = '	var phIdItem 				= "#phItemStockBox' . $typeView . '" + phProductId;';
        $s[] = '	var phProductAddToCart 		= ".phProductAddToCart' . $typeView . '" + phProductId;';// display or hide add to cart button
        $s[] = '	var phProductAddToCartIcon 	= ".phProductAddToCartIcon' . $typeView . '" + phProductId;';// display or hide add to cart icon
        $s[] = '	var phClass 				= "' . $class . '";';
        $s[] = '	var phTypeView 				= "' . $typeView . '";';

        $s[] = '	var phData 	= \'id=\'+phId+\'&\'+phDataA1+\'&\'+phDataA2+\'&\'+\'class=\'+phClass+\'&\'+\'typeview=\'+phTypeView;';
        *//*

        $s = [];
        $s[] = 'function phAjaxChangeStock' . $typeView . '(phProductId, phDataA1, phDataA2){';
        $s[] = '	var phUrl 	= "' . $urlAjax . '";';
        $s[] = '	var phOptions = [];';
        $s[] = '	phOptions["id"] = phProductId;';
        $s[] = '	phOptions["id_item"] = "#phItemStockBox' . $typeView . '" + phProductId;';
        $s[] = '	phOptions["product_add_to_cart_item"] 		= ".phProductAddToCart' . $typeView . '" + phProductId;';// display or hide add to cart button
        $s[] = '	phOptions["product_add_to_cart_item_icon"] 	= ".phProductAddToCartIcon' . $typeView . '" + phProductId;';// display or hide add to cart icon
        $s[] = '	phOptions["view"] = ' . (int)$typeView . ';';
        $s[] = '	phOptions["method"]  = ' . (int)$hide_add_to_cart_stock . ';';
        $s[] = '	phOptions["task"]  = "change";';
        $s[] = '	phOptions["type"]  = "changestock";';
        $s[] = '	phOptions["class"]  = "' . $class . '";';
        $s[] = '	var phData 	= \'id=\'+ phOptions["id"] +\'&\'+ phDataA1 +\'&\'+ phDataA2 +\'&\'+\'class=\'+ phOptions["class"] +\'&\'+\'typeview=\'+ phOptions["view"];';
        $s[] = '	phDoRequestMethods(phUrl, phData, phOptions);';
        $s[] = '}';
        $s[] = ' ';


/*

        $s[] = '	j Query.ajax({';
        $s[] = '		type: "POST",';
        $s[] = '		url: phUrl,';
        $s[] = '		async: "false",';
        $s[] = '		cache: "false",';
        $s[] = '		data: phData,';
        $s[] = '		dataType:"JSON",';
        $s[] = '		success: function(data){';
        $s[] = '			if (data.status == 1){';

        if ($hide_add_to_cart_stock == 1) {
            $s[] = '				if (data.stock < 1) {';
            //$s[] = '					j Query(phProductAddToCart).hide();';
            $s[] = '					j Query(phProductAddToCart).css(\'visibility\', \'hidden\');';
            $s[] = '					j Query(phProductAddToCartIcon).css(\'display\', \'none\');';

            $s[] = '				} else {';
            //$s[] = '					j Query(phProductAddToCart).show();';
            $s[] = '					j Query(phProductAddToCart).css(\'visibility\', \'visible\');';
            $s[] = '					j Query(phProductAddToCartIcon).css(\'display\', \'block\');';
            $s[] = '				}';
        }

        $s[] = '				j Query(phIdItem).html(data.item);';
        $s[] = '			  } else {';// Don't change the price box, don't render any error message
        $s[] = '			  }';
        $s[] = '		}';
        $s[] = '	})';
        $s[] = '}';
        $s[] = ' ';
*//*
        $s[] = 'j Query(document).ready(function(){';
        $s[] = '	j Query(document).on(\'change\', \'select.phj' . $typeView . '.phjProductAttribute\', function(){';// select box
        //$s[] = '		j Query(this).off("change");';
        $s[] = '		var phProductId = j Query(this).data(\'product-id\');';
        $s[] = '		var phProductGroup = \'.phjAddToCartV' . $typeView . 'P\' + phProductId;';
        $s[] = '		var phDataA1 = j Query(phProductGroup).find(\'select\').serialize();';// All Selects
        $s[] = '		var phDataA2 = j Query(phProductGroup).find(\':checkbox\').serialize();';// All Checkboxes
        $s[] = '		phAjaxChangeStock' . $typeView . '(phProductId, phDataA1, phDataA2);';// If REQUIRED, don't allow to untick image or color "select box" - see j Query.phocaattribute.js
        $s[] = '	})';

        $s[] = '    var phCheckboxA             =  ".ph-checkbox-attribute.phj' . $typeView . '.phjProductAttribute"';
        //$s[] = '    var phCheckboxAInputChecked =  phCheckboxA + " input:checked"';
        $s[] = '	j Query(document).on(\'click\', phCheckboxA, function(e){';// check box
        $s[] = '        if (e.target.tagName.toUpperCase() === "LABEL") { return;}';// Prevent from twice running
        if ($theme == 'bs4') {
            $s[] = '        if (e.target.tagName.toUpperCase() === "SPAN" || e.target.tagName.toUpperCase() === "IMG") { return;}';// Prevent from twice running
        }
        $s[] = '		var phProductId = j Query(this).data(\'product-id\');';
        $s[] = '		var phProductGroup = \'.phjAddToCartV' . $typeView . 'P\' + phProductId;';
        $s[] = '		var phDataA1 = j Query(phProductGroup).find(\'select\').serialize();';// All Selects
        $s[] = '		var phDataA2 = j Query(phProductGroup).find(\':checkbox\').serialize();';// All Checkboxes

        // If REQUIRED, don't allow to untick all checkboxes
        $s[] = '		var phRequired = j Query(this).data("required");';
        $s[] = '        var phCheckboxAInputChecked =  "#" + j Query(this).attr("id") + " input:checked"';
        $s[] = '        var phACheckedLength = j Query(phCheckboxAInputChecked).length;';

        $s[] = '        if (phACheckedLength == 0) {';
        $s[] = '            var phThisLabel = j Query(e.target).parent();';// Bootstrap checkboxes - colors, images
        $s[] = '            phThisLabel.addClass("active");';// Bootstrap checkboxes - colors, images
        $s[] = '            e.preventDefault();';
        $s[] = '            return false;';
        $s[] = '        }';

        $s[] = '		phAjaxChangeStock' . $typeView . '(phProductId, phDataA1, phDataA2);';
        $s[] = '	})';

        $s[] = '})';
        $s[] = ' ';
        Factory::getDocument()->addScriptDeclaration(implode("\n", $s));
    }*/

    /*
     * JS equivalent to Price::getPriceFormat();
     */

    public static function getPriceFormatJavascript($price_decimals, $price_dec_symbol, $price_thousands_sep, $price_currency_symbol, $price_prefix, $price_suffix, $price_format) {
        self::addFrontendScriptOptions([], [
            'priceFormat' => [
                'decimals' => (int)$price_decimals,
                'decSymbol' => $price_dec_symbol,
                'thousandsSep' => $price_thousands_sep,
                'currencySymbol' => $price_currency_symbol,
                'prefix' => $price_prefix,
                'suffix' => $price_suffix,
                'format' => (int)$price_format,
            ],
        ]);
    }







    /*
     * Two features in one function
     * 1) return required parts
     *    If the attribute is required, return different required parts (attribute - html5, class - j Query, span - heading)
     * 2) Initialize j Query Check for required fields working with HTML 5
     *    Checkboxes cannot be checked by HTML 5, so we need help of j Query which manage for example:
     *    There are 3 checkboxes - one selected, two not (It is OK but not for HTML5)
     */
    public static function renderRequiredParts($id, $required) {

        // If the attribute is required
        $req['attribute']   = '';// Attribute - required field HTML 5
        $req['span']        = '';// Span - displayed * next to title
        $req['class']       = '';// Class - Checkboxes cannot be checked per HTML 5, j Query used RenderJs::renderCheckBoxRequired()
        $req['required']    = 0;// data-required attribute

        if ($required) {
            $req['attribute']   = ' required="" aria-required="true"';
            $req['span']        = ' <span class="ph-req">*</span>';
            $req['class']       = ' checkbox-group-' . (int)$id . ' checkbox-group required';
            $req['required']    = 1;
        }
        return $req;
    }

    public static function renderJsScrollTo($scrollTo = '', $animation = 0) {
        self::addFrontendScriptOptions(
            ['scrollTo' => (string)$scrollTo,
            'scrollAnimation' => (int)$animation]
        );
    }

    /*
    public static function renderDetectVirtualKeyboard() {
        $s 	= [];
        $s[] = 'j Query(document).ready(function(){';
        $s[] = '  var phDefaultSize = j Query(window).width() + j Query(window).height()';
        $s[] = '  j Query(window).resize(function(){';
        $s[] = '    if(j Query(window).width() + j Query(window).height() != phDefaultSize){';
        $s[] = '       ';
        $s[] = '      j Query(".ph-pos-wrap-main").css("position","fixed");';
        $s[] = '    } else {';
        $s[] = '       ';
        $s[] = '      j Query(".ph-pos-wrap-main").css("position","relative");';
        $s[] = '    }';
        $s[] = '  });';
        $s[] = '});';
        Factory::getDocument()->addScriptDeclaration(implode("\n", $s));
    }
    */

    public static function renderAjaxAskAQuestion($options = array()) {

        $paramsC = Utils::getComponentParameters();
        $item_askquestion = $paramsC->get('item_askquestion', 0);
        $popup_askquestion = $paramsC->get('popup_askquestion', 0);

        if ($item_askquestion > 0 && $popup_askquestion == 2) {
            self::addFrontendScriptOptions();
        }
    }

    public static function renderModalCommonIframeWindow($options = []) {
        self::addFrontendScriptOptions([], [
            'modalCommonIframeAllowGeolocation' => !empty($options['allow_geolocation']) ? 1 : 0,
        ]);
    }

    public final function __clone()
    {
        throw new \Exception('Function Error: Cannot clone instance of Singleton pattern', 500);
        return false;
    }
}

?>
