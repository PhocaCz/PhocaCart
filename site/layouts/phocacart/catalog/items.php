<?php


/* @package Joomla
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */
defined('_JEXEC') or die();
use Phoca\Component\Phocacart\Administrator\Attribute\Attribute;
use Phoca\Component\Phocacart\Administrator\Discount\DiscountCart;
use Phoca\Component\Phocacart\Administrator\Discount\DiscountProduct;
use Phoca\Component\Phocacart\Administrator\Image\Image;
use Phoca\Component\Phocacart\Administrator\Manufacturer\Manufacturer;
use Phoca\Component\Phocacart\Administrator\Price\Price;
use Phoca\Component\Phocacart\Administrator\Render\RenderFront;
use Phoca\Component\Phocacart\Administrator\Route\Route as PhocaRoute;
use Phoca\Component\Phocacart\Administrator\Stock\Stock;
use Phoca\Component\Phocacart\Administrator\Tag\Tag;
use Phoca\Component\Phocacart\Administrator\Text\Text as PhocaText;
use Phoca\Component\Phocacart\Administrator\Utils\UtilsInfo;
use Joomla\CMS\Layout\FileLayout;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Language\Text;
use Joomla\Registry\Registry;
use Phoca\Component\Phocacart\Administrator\Dispatcher\EventDispatcher;
use Phoca\Component\Phocacart\Administrator\Event;
use Joomla\CMS\HTML\HTMLHelper;



$t = $displayData['t'];
$s = $displayData['s'];
$p = $displayData['p'];
$items = $displayData['items'];
$viewType = $displayData['viewType'];
$state = $displayData['state'];
$renderPagination = $displayData['renderPagination'];
if (empty($items)) {
    if ($viewType === 'Items') {
        echo '<div class="ph-no-items-found">' . Text::_('COM_PHOCACART_NO_ITEMS_FOUND') . '</div>';
    }

    $state->categoryId = $t['categoryid'];
    $state->popupAskAQuestion = null;
    return;
}
$layoutC = new FileLayout('button_compare', null, ['component' => 'com_phocacart']);
$layoutW = new FileLayout('button_wishlist', null, ['component' => 'com_phocacart']);
$layoutQVB = new FileLayout('button_quickview', null, ['component' => 'com_phocacart']);
$layoutS = new FileLayout('product_stock', null, ['component' => 'com_phocacart']);
$layoutPOQ = new FileLayout('product_order_quantity', null, ['component' => 'com_phocacart']);
$layoutR = new FileLayout('product_rating', null, ['component' => 'com_phocacart']);
$layoutAI = new FileLayout('button_add_to_cart_icon', null, ['component' => 'com_phocacart']);
$layoutIL = new FileLayout('items_list', null, ['component' => 'com_phocacart']);
$layoutIGL = new FileLayout('items_gridlist', null, ['component' => 'com_phocacart']);
$layoutIG = new FileLayout('items_grid', null, ['component' => 'com_phocacart']);

	$price		= new Price;
	$col 		= RenderFront::getColumnClass((int)$t['columns_cat']);
	$colMobile 	= RenderFront::getColumnClass((int)$t['columns_cat_mobile']);

	$lt		= $t['layouttype'];
	$i		= 1; // Not equal Heights

	echo '<div id="phItems" class="ph-items '.$lt.'">';
	echo '<div class="'.RenderFront::completeClass(array($s['c']['row'], $t['class_row_flex'], $t['class_lazyload'], $lt)).'">';

	foreach ($items as $v) {

		if (isset($v->taxhide)) {
			$registry = new Registry;
			$registry->loadString($v->taxhide);
			$v->taxhide = $registry->toArray();
		}

		if ($viewType === 'Items') {
			$t['categoryid'] = (int)$v->catid;
		}

		$label 		= RenderFront::getLabel($v->date, $v->sales, $v->featured);
		$link 		= Route::_(PhocaRoute::getItemRoute($v->id, $v->catid, $v->alias, $v->catalias));


		// Image data
		$attributesOptions 	= $t['hide_attributes_category'] == 0 ? Attribute::getAttributesAndOptions((int)$v->id) : array();
		if (!isset($v->additional_image)) { $v->additional_image = '';}
		$image = Image::getImageDisplay($v->image, $v->additional_image, $t['pathitem'], $t['switch_image_category_items'], $t['image_width_cat'], $t['image_height_cat'], '', $lt, $attributesOptions);


		// :L: IMAGE
		$dI	= [];
		if (isset($image['image']->rel) && $image['image']->rel != '') {
			$dI['t']				= $t;
			$dI['s']				= $s;
			$dI['product_id']		= (int)$v->id;
			$dI['layouttype']		= $lt;
            $dI['title']			= $v->title;
			$dI['image']			= $image;
			$dI['typeview']			= $viewType;
		}

		// :L: COMPARE
		$icon 				= [];
		$icon['compare'] 	= '';
		if ($t['display_compare'] == 1) {
			$d			= [];
			$d['s']		= $s;
			$d['linkc']	= $t['linkcomparison'];
			$d['id']	= (int)$v->id;
			$d['catid']	= $t['categoryid'];
			$d['return']= $t['actionbase64'];
			$d['method']= $t['add_compare_method'];
			$icon['compare'] = $layoutC->render($d);
		}

		// :L: WISHLIST
		$icon['wishlist'] = '';
		if ($t['display_wishlist'] == 1) {
			$d			= [];
			$d['s']		= $s;
			$d['linkw']	= $t['linkwishlist'];
			$d['id']	= (int)$v->id;
			$d['catid']	= $t['categoryid'];
			$d['return']= $t['actionbase64'];
			$d['method']= $t['add_wishlist_method'];
			$icon['wishlist'] = $layoutW->render($d);
		}

		// :L: QUICKVIEW
		$icon['quickview'] = '';
		if ($t['display_quickview'] == 1) {
			$d				= [];
			$d['s']			= $s;
			$d['linkqvb']	= Route::_(PhocaRoute::getItemRoute($v->id, $v->catid, $v->alias, $v->catalias));
			$d['id']		= (int)$v->id;
			$d['type']		= (int)$v->type;
			$d['catid']		= $viewType === 'Category' && $t['display_products_all_subcategories'] == 1 ? $v->catid : $t['categoryid'];
			$d['return']	= $t['actionbase64'];
			$icon['quickview'] = $layoutQVB->render($d);
		}

		// :L: PRICE
		$dP = [];
		$priceItems = [];
		if ($t['can_display_price']) {

			$dP['type'] = $v->type;// PRODUCTTYPE

			$priceItems	= $price->getPriceItems($v->price, $v->taxid, $v->taxrate, $v->taxcalculationtype, $v->taxtitle, $v->unit_amount, $v->unit_unit, 1, 1, $v->group_price, $v->taxhide);

			$price->getPriceItemsChangedByAttributes($priceItems, $attributesOptions, $price, $v);
			$dP['priceitemsorig']= [];
			$dP['priceitems']	= $priceItems;

			if ($v->price_original != '' && $v->price_original > 0) {
				$dP['priceitemsorig'] = $price->getPriceItems($v->price_original, $v->taxid, $v->taxrate, $v->taxcalculationtype, '', 0, '', 0, 1, null, $v->taxhide);
			}
			//$dP['class']		= 'ph-category-price-box '.$lt;
			$dP['class']		= 'ph-category-price-box';// Cannot be dynamic as can change per ajax - this can cause jumping of boxes
			$dP['product_id']	= (int)$v->id;
			$dP['typeview']		= $viewType;
			$dP['subscription_scenario'] = isset($v->subscription_scenario) ? $v->subscription_scenario : null;

			// Display discount price
			// Move standard prices to new variable (product price -> product discount)
			$dP['priceitemsdiscount']		= $dP['priceitems'];
			$dP['discount'] 				= DiscountProduct::getProductDiscountPrice($v->id, $dP['priceitemsdiscount']);

			// Display cart discount (global discount) in product views - under specific conditions only
			// Move product discount prices to new variable (product price -> product discount -> product discount cart)
			$dP['priceitemsdiscountcart']	= $dP['priceitemsdiscount'];
			$dP['discountcart']				= DiscountCart::getCartDiscountPriceForProduct($v->id, $v->catid, $dP['priceitemsdiscountcart']);

			$dP['zero_price']		= 1;// Apply zero price if possible
		}


		// :L: LINK TO PRODUCT VIEW
		$dV = [];
		$dV['s'] = $s;
		$dV['display_view_product_button'] 	= $t['display_view_product_button'];
		if ((int)$t['display_view_product_button'] > 0) {
			$dV['link']							= $link;
			//$dV['display_view_product_button'] 	= $t['display_view_product_button'];
		}

		// :L: ADD TO CART
		$dA = $dA2 = $dA3 = $dA4 = $dAb = $dF = [];
		$icon['addtocart'] = '';

		// Different button or icons
		// Button can be hidden based on price This variable is used for displaying Ask Question
		$addToCartHidden = 0;// Design parameter - if there is no button (add to cart, paddle link, external link), used e.g. for displaying ask a question button

		// STOCK ===================================================
		// Set stock: product, variations, or advanced stock status
		$dSO 				= '';
		$dA['class_btn']	= '';
		$dA['class_icon']	= '';
		if ($viewType === 'Items') {
			$dA['s'] = $s;
		}
		if ($t['display_stock_status'] == 2 || $t['display_stock_status'] == 3) {

			$stockStatus 				= [];
			$stock 						= Stock::getStockItemsChangedByAttributes($stockStatus, $attributesOptions, $v);

			if ($t['hide_add_to_cart_stock'] == 1 && (int)$stock < 1) {
				$dA['class_btn'] 		= 'ph-visibility-hidden';// hide button
				$dA['class_icon']		= 'ph-display-none';// hide icon
				$addToCartHidden 			= 1;// used for displaying Ask Question
			}

			if($stockStatus['stock_status'] || $stockStatus['stock_count'] !== false) {
				$dS							= [];
				$dS['s']	                = $s;
				$dS['class']				= 'ph-category-stock-box';
				$dS['product_id']			= (int)$v->id;
				$dS['typeview']				= 'Category';
				$dS['stock_status_class']	= isset($stockStatus['stock_status_class']) ? $stockStatus['stock_status_class'] : '';
				$dS['stock_status_output'] 	= Stock::getStockStatusOutput($stockStatus);
				$dSO = $layoutS->render($dS);
			}

			if($stockStatus['min_quantity']) {
				$dPOQ						= [];
				$dPOQ['s']	                = $s;
				$dPOQ['text']				= Text::_('COM_PHOCACART_MINIMUM_ORDER_QUANTITY');
				$dPOQ['status']				= $stockStatus['min_quantity'];
				$dSO .= $layoutPOQ->render($dPOQ);
			}

			if($stockStatus['min_multiple_quantity']) {
				$dPOQ						= [];
				$dPOQ['s']	                = $s;
				$dPOQ['text']				= Text::_('COM_PHOCACART_MINIMUM_MULTIPLE_ORDER_QUANTITY');
				$dPOQ['status']				= $stockStatus['min_multiple_quantity'];
				$dSO .= $layoutPOQ->render($dPOQ);
			}

			if($stockStatus['max_quantity']) {
				$dPOQ						= [];
				$dPOQ['s']	                = $s;
				$dPOQ['text']				= Text::_('COM_PHOCACART_MAXIMUM_ORDER_QUANTITY');
				$dPOQ['status']				= $stockStatus['max_quantity'];
				$dSO .= $layoutPOQ->render($dPOQ);
			}
		}
		// END STOCK ================================================


		// ------------------------------------
		// BUTTONS + ICONS
		// ------------------------------------
		// Prepare data for Add to cart button
		// - Add To Cart Standard Button
		// - Add to Cart Icon Button
		// - Add to Cart Icon Only
		if ((int)$t['category_addtocart'] == 1 || (int)$t['category_addtocart'] == 4 || $t['display_addtocart_icon'] == 1) {

			// FORM DATA
            $dF['s']	                = $s;
			$dF['linkch']				= $t['linkcheckout'];// link to checkout (add to cart)
			$dF['id']					= (int)$v->id;
			$dF['sku']					= isset($v->sku) ? $v->sku : '';
			$dF['ean']					= isset($v->ean) ? $v->ean : '';
			$dF['basepricenetto']       = isset($dP['priceitems']['nettocurrency']) ? $dP['priceitems']['nettocurrency'] : '';
            $dF['basepricetax']         = isset($dP['priceitems']['taxcurrency']) ? $dP['priceitems']['taxcurrency'] : '';
            $dF['basepricebrutto']      = isset($dP['priceitems']['bruttocurrency']) ? $dP['priceitems']['bruttocurrency'] : '';
            $dF['title']				= isset($v->title) ? $v->title : '';
			$dF['catid']				= $viewType === 'Category' && $t['display_products_all_subcategories'] == 1 ? $v->catid : $t['categoryid'];
			$dF['return']				= $t['actionbase64'];
			$dF['typeview']				= $viewType;
			$dA['type']					= (int)$v->type;
			$dA['addtocart']			= $t['category_addtocart'];
			$dA['addtocart_icon']		= $t['display_addtocart_icon'];

			// Both buttons + icon
			$dA['s']					= $s;
			$dA['id']					= (int)$v->id;
			$dA['link']					= $link;// link to item (product) view e.g. when there are required attributes - we cannot add it to cart
			$dA['addtocart']			= $t['category_addtocart'];
			$dA['method']				= $t['add_cart_method'];
			$dA['typeview']				= $viewType;

			// ATTRIBUTES, OPTIONS
			$dAb['s']						= $s;
			$dAb['attr_options']			= $attributesOptions;
			$dAb['hide_attributes']			= $t['hide_attributes_category'];
			$dAb['dynamic_change_image'] 	= $t['dynamic_change_image'];
			$dAb['remove_select_option_attribute']	= $t['remove_select_option_attribute'];
			$dAb['zero_attribute_price']	= $t['zero_attribute_price'];
			$dAb['stock_calculation']		= (int)$v->stock_calculation;
			$dAb['pathitem']				= $t['pathitem'];

			$dAb['product_id']				= (int)$v->id;
			$dAb['gift_types']				= $v->gift_types;
			$dAb['image_size']				= $image['size'];
			$dAb['typeview']				= $viewType;
			$dAb['price']					= $price;
			$dAb['priceitems']				= $priceItems;

			// Attribute is required and we don't display it in category/items view, se we need to redirect to detail view
			$dA['selectoptions']	= 0;
			if (isset($v->attribute_required) && $v->attribute_required == 1 && $t['hide_attributes_category'] == 1) {
				$dA['selectoptions']	= 1;
			}

			// Add To Cart as Icon
			if ($t['display_addtocart_icon'] == 1) {
				$icon['addtocart'] 	= $layoutAI->render($dA);

			}
		}


		// Type 3 is Product Price on Demand - there is no add to cart button except Quick View Button
		if ($v->type == 3 && (int)$t['category_addtocart'] != 104) {
			// PRODUCTTYPE - price on demand price cannot be added to cart
			$dA = []; // Skip Standard Add to cart button
			$icon['addtocart'] = '';// Skip Add to cart icon except Quick View Button
			$dF = [];// Skip form
			$addToCartHidden = 1;
		} else if ($t['hide_add_to_cart_zero_price'] == 1 && $v->price == 0) {
			// Don't display Add to Cart in case the price is zero
			$dA = []; // Skip Standard Add to cart button
			$icon['addtocart'] = '';// Skip Add to cart icon
			$dF = [];// Skip form
			$addToCartHidden = 1;
		} else if ((int)$t['category_addtocart'] == 1 || (int)$t['category_addtocart'] == 4) {
			// ADD TO CART BUTTONS - we have data yet
		} else if ((int)$t['category_addtocart'] == 102 && (int)$v->external_id != '') {
			// EXTERNAL LINK PADDLE
			$dA2['t']				= $t;
			$dA2['s']				= $s;
			$dA2['external_id']		= (int)$v->external_id;
			$dA2['return']			= $t['actionbase64'];

			$dA = []; // Skip Standard Add to cart button
			$icon['addtocart'] = '';// Skip Add to cart icon
			$dF = [];// Skip form

		} else if ((int)$t['category_addtocart'] == 103 && $v->external_link != '') {
			// EXTERNAL LINK
			$dA3['t']				= $t;
			$dA3['s']				= $s;
			$dA3['external_link']	= $v->external_link;
			$dA3['external_text']	= $v->external_text;
			$dA3['return']			= $t['actionbase64'];

			$dA = []; // Skip Standard Add to cart button
			$icon['addtocart'] = '';// Skip Add to cart icon
			$dF = [];// Skip form

		} else if ((int)$t['category_addtocart'] == 104) {
			// QUICK VIEW
			$dA4				= [];
			$dA4['s']			= $s;
			$dA4['linkqvb']		= Route::_(PhocaRoute::getItemRoute($v->id, $v->catid, $v->alias, $v->catalias));
			$dA4['id']			= (int)$v->id;
			$dA4['catid']		= $t['categoryid'];
			$dA4['return']		= $t['actionbase64'];
			$dA4['button'] 		= 1;

			$dA = []; // Skip Standard Add to cart button
			$icon['addtocart'] = '';// Skip Add to cart icon
			$dF = [];// Skip form

		} else {
			// ADD TO CART ICON ONLY (NO BUTTONS)
			$dA = []; // Skip Standard Add to cart button
			// We remove the $dA completely, even for the icon, but the icon has the data already stored in $icon['addtocart']
			// so no problem with removing the data completely
			// $dA for button will be rendered
			// $dA for icon was rendered already
			// Do not skip the form here
			$addToCartHidden = 1;
		}
		// ---------------------------- END BUTTONS

		$dQ	= [];
		if (((int)$t['category_askquestion'] == 1) || ($t['category_askquestion'] == 2 && ((int)$t['category_addtocart'] == 0 || $addToCartHidden != 0))) {

			$dQ['s']			= $s;
			$dQ['id']			= (int)$v->id;
			$dQ['catid']		= $t['categoryid'];
			$dQ['popup']		= 0;
			$tmpl				= '';
			if ((int)$t['popup_askquestion'] > 0) {
				$dQ['popup']		= (int)$t['popup_askquestion'];
				$popupAskAQuestion	= (int)$t['popup_askquestion'];
				$tmpl				= 'tmpl=component';
			}
			$dQ['link']			=  Route::_(PhocaRoute::getQuestionRoute($v->id, $v->catid, $v->alias, $v->catalias, $tmpl));
			$dQ['return']		= $t['actionbase64'];
		}


		// ======
		// RENDER
		// ======
		$dL 					= [];
		$dL['t']				= $t;
		$dL['s']				= $s;
		$dL['col']				= $col;
		$dL['col_mobile']		= $colMobile;
		$dL['link'] 			= $link;
		$dL['lt']				= $lt;// Layout Type
		$dL['layout']['dI']		= $dI;// Image
		$dL['layout']['dP']		= $dP;// Price
		$dL['layout']['dSO']	= $dSO;// Stock Output
		$dL['layout']['dF']		= $dF;// Form
		$dL['layout']['dAb']	= $dAb;// Attributes
		$dL['layout']['dV']		= $dV;// Link to Product View
		$dL['layout']['dA']		= $dA;// Button Add to Cart
		$dL['layout']['dA2']	= $dA2;// Button Buy now
		$dL['layout']['dA3']	= $dA3;// Button external link
		$dL['layout']['dA4']	= $dA4;// Button external link
		$dL['layout']['dQ']		= $dQ;// Ask A Question


		$dL['icon']				= $icon;// Icons
		// Additional class
		$classAdditional = [];
		if (RenderFront::renderNewIcon($v->date, 1, 1)) {
			$classAdditional[] = 'pc-status-new';
		}
		if (RenderFront::renderHotIcon($v->sales, 1, 1)) {
			$classAdditional[] = 'pc-status-hot';
		}
		if (RenderFront::renderFeaturedIcon($v->featured, 1, 1)) {
			$classAdditional[] = 'pc-status-featured';
		}

		if (isset($dP['discount']) && $dP['discount']) {
            $classAdditional[] = 'pc-status-discount-product';
        }

        if (isset($dP['discountcart']) && $dP['discountcart']) {
            $classAdditional[] = 'pc-status-discount-cart';
        }

		$dL['class_additional'] = !empty($classAdditional) ? implode(' ', $classAdditional) : '';// Additional class
		$dL['product_header']	= RenderFront::renderProductHeader($t['product_name_link'], $v, 'item', '', $lt);
        $dL['item']             = $v;
		//$dL['product_header'] .= '<div>SKU: '.$v->sku.'</div>';
		//$dL['product_header'] .= '<div>EAN: '.$v->ean.'</div>';

		// Events
		$eventClass = '\\Phoca\\Component\\Phocacart\\Administrator\\Event\\View\\' . $viewType . '\\ItemAfterAddToCart';
		$results = EventDispatcher::dispatch(new $eventClass('com_phocacart.' . strtolower($viewType), $v, $p));
		$dL['event']['onCategoryItemsItemAfterAddToCart'] = trim(implode("\n", $results));

		// LABELS
		$dL['labels'] =  $label['new'] . $label['hot'] . $label['feat'];
		$tagLabelsOutput = Tag::getTagsRendered((int)$v->id, $t['category_display_labels']);
		if ($tagLabelsOutput != '') {
			$dL['labels'] .= $tagLabelsOutput;
		}

		// REVIEW - STAR RATING
		$dL['review'] = '';
		if ((int)$t['display_star_rating'] > 0) {
			$d							= [];
			$d['s']	                    = $s;
			$d['rating']				= isset($v->rating) && (int)$v->rating > 0 ? (int)$v->rating : 0;
			$d['size']					= 16;
			$d['display_star_rating']	= (int)$t['display_star_rating'];
			$dL['review'] = $layoutR->render($d);
		}

		// DESCRIPTION
		$dL['description'] = '';
		if ($t['cv_display_description'] == 1 && $v->description != '') {
			$dL['description'] = '<div class="ph-item-desc">' . HTMLHelper::_('content.prepare', $v->description) . '</div>';
		}

		// TAGS
		$dL['tags'] =  '';
		$tagsOutput = Tag::getTagsRendered((int)$v->id, $t['category_display_tags'], $t['tag_separator']);
		if ($tagsOutput != '') {
			$dL['tags'] .= $tagsOutput;
		}

		// MANUFACTURER
		$dL['manufacturer'] =  '';
		if ($t['category_display_manufacturer'] > 0 && (int)$v->manufacturerid > 0 && $v->manufacturertitle != '') {
			$dL['manufacturer'] .= Manufacturer::getManufacturerRendered((int)$v->manufacturerid, $v->manufacturertitle, $v->manufactureralias, $t['manufacturer_alias'], $t['category_display_manufacturer'], 0, '');
		}

		// AUDIO PLAYER
		$dL['audio_player'] = '';
		if (!empty($t['display_file_play']) && !empty($t['display_audio_player']) && isset($v->public_play_file) && $v->public_play_file != '' && isset($t['pathpublicfile'])) {
			$dAP = [];
			$dAP['id']                 = (int)$v->id;
			$dAP['publicplayfile']     = $v->public_play_file;
			$dAP['params'] = (string) ($v->params ?? '');
			$dAP['pathpublicfile']     = $t['pathpublicfile'];
			$dAP['display_audio_player'] = true;
			$dAP['title']              = isset($v->public_play_text) ? $v->public_play_text : '';
			$layoutAudioPlayer = new FileLayout('product_play', null, ['component' => 'com_phocacart']);
			$dL['audio_player'] = $layoutAudioPlayer->render($dAP);
			$audioTrackCount = ($audioTrackCount ?? 0) + 1;
		}

		if ($lt == 'list') {
			echo $layoutIL->render($dL);
		} else if ( $lt == 'gridlist') {
			echo $layoutIGL->render($dL);
		} else  {
			echo $layoutIG->render($dL);
		}
		// --------------- END RENDER





		if ($i%(int)$t['columns_cat'] == 0) {
			echo '<div class="ph-cb '.($viewType === 'Items' ? $lt : '').'"></div>';
		}
		$i++;
	}

	echo '</div>';// end row (row-flex)
	echo '<div class="ph-cb '.($viewType === 'Items' ? $lt : '').'"></div>';

	echo $renderPagination($t);

	// AUDIO PLAYER DOCK — rendered once after all products if dock is enabled and at least one track was shown
	if (!empty($t['display_audio_player_dock']) && !empty($audioTrackCount)) {
		$layoutAudioDock = new FileLayout('audio_player_dock', null, ['component' => 'com_phocacart']);
		echo $layoutAudioDock->render([]);
	}

	echo '</div>'. "\n"; // end items
$state->categoryId = $t['categoryid'];
$state->popupAskAQuestion = isset($popupAskAQuestion) ? $popupAskAQuestion : null;
