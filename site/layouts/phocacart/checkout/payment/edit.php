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
$paymentMethods = $t['paymentmethods'] ?? [];
$paymentDisabled = !empty($t['opc_payment_locked']) ? ' disabled="disabled"' : '';
$paymentLockedClass = !empty($t['opc_payment_locked']) ? ' ph-opc-payment-locked' : '';
$opc = !empty($t['opc']);

use Phoca\Component\Phocacart\Administrator\Price\Price;
use Phoca\Component\Phocacart\Administrator\Render\RenderFront;
use Phoca\Component\Phocacart\Administrator\Render\RenderIcon;
use Joomla\CMS\Layout\FileLayout;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\HTML\HTMLHelper;

$layoutStep = new FileLayout('phocacart.checkout.step', null, ['component' => 'com_phocacart']);
$d				= [];
$d['s']			= $s;
$d['suffix']	= $t['icon_suffix'];
$d['number']	= $t['np'];
$d['type']		= $t['checkout_icon_status'];


	$d['status']	= 'pending';
	$total			= $cart->getTotal();
	$price			= new Price();

	echo '<div class="ph-checkout-box-payment ph-checkout-box-status-'.$d['status'].'">';

	// Paymnet is not added or we edit it but payment is added, we can edit
	// Header
	echo $layoutStep->render($d + [
		'headerClass' => 'ph-checkout-box-header',
		'id'          => 'phcheckoutpaymentedit',
		'title'       => $t['np'] . '. ' . Text::_('COM_PHOCACART_PAYMENT_OPTIONS'),
	]);

	echo '<form action="'.$t['linkcheckout'].'" method="post" class="'.$s['c']['form-horizontal.form-validate'].' phCheckoutPaymentBoxForm'.$paymentLockedClass.'" role="form" id="phCheckoutPayment">';
	echo '<div id="ph-request-message" style="display:none"></div>';


	echo '<div class="'.$s['c']['row'].' ph-checkout-box-action">';

	if ($t['checkout_edit_payment_desc'] > 0) {
		echo '<div class="'.$s['c']['col.xs12.sm12.md12'].'">';
		echo RenderFront::renderArticle($t['checkout_edit_payment_desc']);
		echo '</div>';
	}

	echo '<div class="'.$s['c']['col.xs12.sm12.md12'].' ph-checkout-payment-row" id="phPaymentMethods" >';
	echo '<div class="ph-box-header">'.Text::_('COM_PHOCACART_PAYMENT_METHODS').'</div>';
	echo '</div>';

	//echo '<div class="'.$s['c']['row'].' ph-checkout-shipping-cost-box">';

	echo '<div class="'.$s['c']['row'].' ph-checkout-payment-items-box">';

	foreach($paymentMethods as $k => $v) {

		echo '<div class="'.$s['c']['row'].' ph-checkout-item ph-checkout-payment-item">';

		$checked = '';
		if (isset($v->selected) && $v->selected == 1 ) {
			$checked = 'checked="checked"';
		}

		$priceI = $price->getPriceItemsPayment($v->cost, $v->cost_additional, $v->calculation_type, $total[0], $v->taxid, $v->taxrate, $v->taxcalculationtype, $v->taxtitle, 0, 1, 'PAYMENT_', $v->taxhide);

		echo '<div class="'.$s['c']['col.xs12.sm6.md6'].' ph-payment-title-box">';
		echo '<div class="'.$s['c']['controls'] .'">';

		echo '<label><input type="radio" class="'.$s['c']['inputbox.radio'].'" name="phpaymentopt" id="phpaymentopt'.$v->id.'" value="'.$v->id.'" data-payment-title="'.htmlspecialchars($v->title).'" '.$checked.$paymentDisabled.' >';


		if ($v->image != '') {
			echo '<span class="ph-payment-image"><img src="'.Uri::base(true) .'/'. $v->image.'" alt="'.htmlspecialchars(strip_tags($v->title)).'" /></span>';
		}

		echo '<span class="ph-payment-title">'.$v->title.'</span>';
		echo '</label>';
		echo '</div>';



		if ($t['display_payment_desc'] && $v->description != '') {
			echo '<div class="ph-checkout-payment-desc">'.HTMLHelper::_('content.prepare', $v->description).'</div>';
		}

		echo '</div>';

		echo '<div class="'.$s['c']['col.xs12.sm6.md6'].' ph-payment-price-box">';
		echo '<div class="radio">';

		// We can hide netto and tax by tax method
		$displayPriceItems = Price::displayPriceItems($priceI, 'checkoutpayment');
		if ($displayPriceItems['tax'] == 0) {
			$priceI['taxformat'] = '';
		}
		if ($displayPriceItems['netto'] == 0) {
			$priceI['nettoformat'] = '';
		}

		echo '<div class="'.$s['c']['row'].'">';
		if ($t['zero_payment_price'] == 0 && $priceI['zero'] == 1) {
			// Display blank price field
		} else if ($t['zero_payment_price'] == 2 && $priceI['zero'] == 1) {
			// Display free text
			echo '<div class="'.$s['c']['col.xs12.sm8.md8'].' ph-checkout-payment-free-txt"></div>';
			echo '<div class="'.$s['c']['col.xs12.sm4.md4'].' ph-checkout-payment-free">'.Text::_('COM_PHOCACART_FREE').'</div>';
		} else {

			if ($priceI['nettoformat'] == $priceI['bruttoformat']) {

			} else if ($priceI['nettoformat'] != '') {
				echo '<div class="'.$s['c']['col.xs12.sm8.md8'].' ph-checkout-payment-netto-txt">'.$priceI['nettotxt'].'</div>';
				echo '<div class="'.$s['c']['col.xs12.sm4.md4'].' ph-checkout-payment-netto">'.$priceI['nettoformat'].'</div>';
			}

			if ($priceI['taxformat'] != '') {
				echo '<div class="'.$s['c']['col.xs12.sm8.md8'].' ph-checkout-payment-tax-txt">'.$priceI['taxtxt'].'</div>';
				echo '<div class="'.$s['c']['col.xs12.sm4.md4'].' ph-checkout-payment-tax">'.$priceI['taxformat'].'</div>';
			}

			if ($priceI['bruttoformat'] != '') {
				echo '<div class="'.$s['c']['col.xs12.sm8.md8'].' ph-checkout-payment-brutto-txt">'.$priceI['bruttotxt'].'</div>';
				echo '<div class="'.$s['c']['col.xs12.sm4.md4'].' ph-checkout-payment-brutto">'.$priceI['bruttoformat'].'</div>';
			}

			if ($priceI['costinfo'] != '') {
				// Possible variables:
				// $priceI['costinfoprice'] ... raw price without price additional
				// $priceI['costinfopriceadditional'] ... raw additional price
				echo '<div class="'.$s['c']['col.xs12.sm8.md8'].' ph-checkout-payment-cost-info-txt"></div>';
				echo '<div class="'.$s['c']['col.xs12.sm4.md4'].' ph-right ph-checkout-payment-cost-info">'.$priceI['costinfo'].'</div>';

			}
		}

		echo '</div>';// end row

		echo '</div>';// end radio

		echo '</div>';// end row second column
		//echo '<div class="ph-cb grid"></div>';

		echo '</div>'; // end checkout payment item

	}

	//echo '<div class="ph-cb"></div>';

	// COUPON CODE
	if ($t['enable_coupons'] > 0 && $t['display_apply_coupon_form'] == 1) {
		echo '<div class="'.$s['c']['col.xs12.sm12.md12'].'">';
		echo '<label>'.Text::_('COM_PHOCACART_COUPON_CODE'). ' <small>('.Text::_('COM_PHOCACART_APPLY_COUPON_CODE').')</small><br /><input class="'.$s['c']['form-control'].' ph-input-sm ph-input-apply-coupon" type="text" name="phcoupon" id="phcoupon" value="'.$t['couponcodevalue'].'" ></label>';
		if ($opc) {
			echo '<div class="ph-opc-inline-actions">';
			echo '<button type="button" class="'.$s['c']['btn.btn-primary'].' ph-btn" data-ph-opc-action="checkout.opcsavecoupon">'.RenderIcon::icon($s['i']['save'], '', ' ').Text::_('COM_PHOCACART_APPLY_COUPON').'</button>';
			if ((string) $t['couponcodevalue'] !== '') {
				echo '<button type="button" class="'.$s['c']['btn.btn-secondary'].' ph-btn" data-ph-opc-action="checkout.opcsavecoupon" data-ph-opc-clear="phcoupon">'.RenderIcon::icon($s['i']['remove'], '', ' ').Text::_('COM_PHOCACART_REMOVE_COUPON').'</button>';
			}
			echo '</div>';
		}
		echo '</div>';
		//echo '<div class="ph-cb"></div>';
	}

	// REWARD POINTS
	if ($t['rewards']['apply'] && $t['display_apply_reward_points_form'] == 1) {

		echo '<div class="'.$s['c']['col.xs12.sm12.md12'].'">';
		echo '<label>'.Text::_('COM_PHOCACART_REWARD_POINTS').' '.$t['rewards']['text'].'<br /><input class="'.$s['c']['form-control'].' ph-input-sm ph-input-apply-reward-points" type="text" name="phreward" id="phreward" value="'.$t['rewards']['usedvalue'].'" ></label>';
		if ($opc) {
			echo '<div class="ph-opc-inline-actions">';
			echo '<button type="button" class="'.$s['c']['btn.btn-primary'].' ph-btn" data-ph-opc-action="checkout.opcsaverewardpoints">'.RenderIcon::icon($s['i']['save'], '', ' ').Text::_(empty($t['rewards']['usedvalue']) ? 'COM_PHOCACART_APPLY_REWARD_POINTS' : 'COM_PHOCACART_CHANGE_REWARD_POINTS').'</button>';
			echo '</div>';
		}
		echo '</div>';
		//echo '<div class="ph-cb"></div>';
	}

	echo '</div>';// end payment items box
	//echo '</div>';// end payment row

	//echo '<div class="ph-cb"></div>';

	if ($opc) {
		echo '<noscript><div class="'.$s['c']['col.xs12.sm12.md12'].'"><div class="'.$s['c']['pull-right'].' ph-checkout-payment-save">';
		echo '<button class="'.$s['c']['btn.btn-primary.btn-sm'].' ph-btn">'.RenderIcon::icon($s['i']['save'], '', ' ') .Text::_('COM_PHOCACART_CHECKOUT_PAYMENT_SAVE').'</button>';
		echo '</div></div></noscript>';
	} else {
		echo '<div class="'.$s['c']['col.xs12.sm12.md12'].'">';
		echo '<div class="'.$s['c']['pull-right'].' ph-checkout-payment-save">';
		echo '<button class="'.$s['c']['btn.btn-primary.btn-sm'].' ph-btn">'.RenderIcon::icon($s['i']['save'], '', ' ') .Text::_('COM_PHOCACART_CHECKOUT_PAYMENT_SAVE').'</button>';
		echo '</div>';
		echo '</div>';
	}

	//echo '<div class="ph-cb"></div>';
	echo '</div>'."\n";// end box action

	echo '<input type="hidden" name="task" value="checkout.savepayment" />'. "\n";
	echo '<input type="hidden" name="tmpl" value="component" />';
	echo '<input type="hidden" name="option" value="com_phocacart" />'. "\n";
	echo '<input type="hidden" name="return" value="'.$t['actionbase64'].'" />'. "\n";
	echo HTMLHelper::_('form.token');
	echo '</form>'. "\n";

	echo '</div>';// end box payment

// PAYMENT NOT ADDED OR SHIPPING IS EDITED OR ADDRESS IS EDITED
?>
