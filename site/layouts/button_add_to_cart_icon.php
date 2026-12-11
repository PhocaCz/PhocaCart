<?php
/* @package Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */
defined('_JEXEC') or die();
use Phoca\Component\Phocacart\Administrator\Render\RenderIcon;
use Joomla\CMS\Language\Text;
$d = $displayData;

// Add to Cart Form needs to be loaded in default view
//echo $layoutPFS->render($dF);// Start Form
//echo $layoutPFE->render();// End Form

$isBookingProduct = (isset($d['type']) && (int)$d['type'] === 7);
if ($d['selectoptions'] == 1 || $isBookingProduct) {
	// ICON ATTRIBUTE REQUIRED AND ATTRIBUTES NOT DISPLAYED - so we should redirect to detail view

	echo '<div class="ph-category-item-addtocart">';
	echo '<a href="'.$d['link'].'" title="'. Text::_('COM_PHOCACART_CHOOSE_VARIANT') /* Text::_('COM_PHOCACART_SELECT_OPTIONS') */.'" data-bs-toggle="tooltip" data-placement="top">';
	//echo '<span class="'.$d['s']['i']['shopping-cart'].'"></span>';
    echo RenderIcon::icon($d['s']['i']['shopping-cart']);
	echo '</a>';
	echo '</div>';

} else {
	// ICON ATTRIBUTE IS REQUIRED/IS NOT REQUIRED BUT ATTRIBUTES ARE LISTED IN CATEGROY/TEMS VIEW

	$formId = 'phCartAddToCartButton'.(int)$d['id'];

	echo '<div class="ph-category-item-addtocart phProductAddToCartIcon'.$d['typeview'].(int)$d['id'].' '.$d['class_icon'].'"><button type="submit" form="'.$formId.'" class="ph-js-add-to-cart-icon ph-js-icon-submit" data-form-id="'.$formId.'" title="'.Text::_('COM_PHOCACART_ADD_TO_CART').'" data-bs-toggle="tooltip" data-placement="top">';
	//echo '<span class="'.$d['s']['i']['shopping-cart'].'"></span>';
    echo RenderIcon::icon($d['s']['i']['shopping-cart']);
	echo '</button>';
	echo '</div>';
}
