<?php
/* @package Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */
defined('_JEXEC') or die();
$t = $displayData['t'];
$s = $displayData['s'];
$a = $displayData['a'];
$u = $displayData['u'];
$data = $displayData['data'];
$cart = $displayData['cart'];

use Phoca\Component\Phocacart\Administrator\Render\RenderIcon;
use Joomla\CMS\Language\Text;
use Joomla\CMS\HTML\HTMLHelper;

if ($t['enable_coupons'] > 0 && !$t['cartempty']) {


	echo '<div id="ph-request-message" style="display:none"></div>';

	echo '<div class="'.$s['c']['row'].' ph-checkout-box-apply-coupon">';

	echo '<div class="' . $s['c']['col.xs12.sm12.md12'] . '">';

	echo '<form action="'.$t['linkcheckout'].'" method="post" class="form-inline '.$s['c']['form-horizontal.form-validate'].'" role="form" id="phCheckoutCoupon">';
	echo '<div class="' . $s['c']['form-group'] . '">';

	if ($t['couponcodevalue'] != '') {
		// REMOVE COUPON
		echo '<input type="hidden" name="phcoupon" value="" />'. "\n";
		// Make the following input only a design input without name and value - the value for removing is set as empty in hidden field
		// name="phcouponremove" is abstract - not used, named to be ignored when saving form but displayed including the coupon code
		echo '<input class="'.$s['c']['form-control'].' ph-input-sm ph-input-apply-coupon" type="text" name="phcouponremove" id="phcoupon" value="' . $t['couponcodevalue'] . '" >';
		echo '</div>';// end from-group
		echo '<button class="' . $s['c']['btn.btn-primary'] . ' ph-btn">';
		//echo '<span class="' . $s['i']['remove'] . '"></span>';
		echo RenderIcon::icon($s['i']['remove'], '', ' ');
		echo Text::_('COM_PHOCACART_REMOVE_COUPON') . '</button>';
	} else {
		// ADD COUPON
		echo '<input class="'.$s['c']['form-control'].' ph-input-sm ph-input-apply-coupon" type="text" name="phcoupon" id="phcoupon" value="' . $t['couponcodevalue'] . '" >';
		echo '</div>';// end from-group
		echo '<button class="' . $s['c']['btn.btn-primary'] . ' ph-btn">'.RenderIcon::icon($s['i']['save'], '', ' ') . Text::_('COM_PHOCACART_APPLY_COUPON') . '</button>';
	}

	echo '<input type="hidden" name="task" value="checkout.savecoupon" />'. "\n";
	echo '<input type="hidden" name="tmpl" value="component" />';
	echo '<input type="hidden" name="option" value="com_phocacart" />'. "\n";
	echo '<input type="hidden" name="return" value="'.$t['actionbase64'].'" />'. "\n";
	echo HTMLHelper::_('form.token');
	echo '</form>'. "\n";


	echo '</div>';
	echo '</div>' . "\n";// end box action



}

?>
