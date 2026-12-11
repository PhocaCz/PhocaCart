<?php
/* @package Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */

use Joomla\CMS\Factory;

defined('_JEXEC') or die();
$t = $displayData['t'];
$s = $displayData['s'];
$a = $displayData['a'];
$u = $displayData['u'];
$data = $displayData['data'];
$cart = $displayData['cart'];
$shippingMethods = $t['shippingmethods'] ?? [];
$isOpc = !empty($t['opc']);
$currentShipping = $cart->getShippingMethod();
$currentShippingId = (int) ($currentShipping['id'] ?? 0);
$currentShippingParams = $currentShipping['params_shipping'] ?? [];
if (is_string($currentShippingParams) && $currentShippingParams !== '') {
	$decodedShippingParams = json_decode($currentShippingParams, true);
	$currentShippingParams = is_array($decodedShippingParams) ? $decodedShippingParams : [];
} elseif (!is_array($currentShippingParams)) {
	$currentShippingParams = [];
}

use Phoca\Component\Phocacart\Administrator\Price\Price;
use Phoca\Component\Phocacart\Administrator\Render\RenderFront;
use Phoca\Component\Phocacart\Administrator\Render\RenderIcon;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\FileLayout;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\HTML\HTMLHelper;
use Phoca\Component\Phocacart\Administrator\Dispatcher\EventDispatcher;
use Phoca\Component\Phocacart\Administrator\Event;

$layoutStep = new FileLayout('phocacart.checkout.step', null, ['component' => 'com_phocacart']);
$d				= [];
$d['s']			= $s;
$d['suffix']	= $t['icon_suffix'];
$d['number']	= $t['ns'];
$d['type']		= $t['checkout_icon_status'];

$price	= new Price();


	$d['status']	= 'pending';
	$total			= $cart->getTotal();
	$price			= new Price();

	echo '<div class="ph-checkout-box-shipping ph-checkout-box-status-'.$d['status'].'">';


	// Header
	echo $layoutStep->render($d + [
		'headerClass' => 'ph-checkout-box-header',
		'id'          => 'phcheckoutshippingedit',
		'title'       => $t['ns'] . '. ' . Text::_('COM_PHOCACART_SHIPPING_OPTIONS'),
	]);


	echo '<form action="'.$t['linkcheckout'].'" method="post" class="'.$s['c']['form-horizontal.form-validate'].' phCheckoutShippingBoxForm" role="form" id="phCheckoutShipping">';
	echo '<div id="ph-request-message" style="display:none"></div>';


	echo '<div class="'.$s['c']['row'].' ph-checkout-box-action">';

	if ($t['checkout_edit_shipping_desc'] > 0) {
		echo '<div class="'.$s['c']['col.xs12.sm12.md12'].'">';
		echo RenderFront::renderArticle($t['checkout_edit_shipping_desc']);
		echo '</div>';
	}

	echo '<div class="'.$s['c']['col.xs12.sm12.md12'].' ph-checkout-shipping-row" id="phShippingMethods" >';
	echo '<div class="ph-box-header">'.Text::_('COM_PHOCACART_SHIPPING_METHODS').'</div>';
	echo '</div>';


	//echo '<div class="'.$s['c']['row'].' ph-checkout-shipping-cost-box">';

	echo '<div class="'.$s['c']['row'].' ph-checkout-shipping-items-box">';

	foreach($shippingMethods as $k => $v) {

		echo '<div class="'.$s['c']['row'].' ph-checkout-item ph-checkout-shipping-item">';

		$checked = '';
		if (isset($v->selected) && $v->selected == 1 ) {
			$checked = 'checked="checked"';
		}

		$priceI = $price->getPriceItemsShipping($v->cost, $v->cost_additional, $v->calculation_type, $total[0], $v->taxid, $v->taxrate, $v->taxcalculationtype, $v->taxtitle, 0, 1, 'SHIPPING_', $v->taxhide);

		echo '<div class="'.$s['c']['col.xs12.sm6.md6'].' ph-shipping-title-box">';

		echo '<div class="'.$s['c']['controls'] .'">';
		echo '<label><input type="radio" class="'.$s['c']['inputbox.radio'].'" name="phshippingopt" id="phshippingopt'.$v->id.'" value="'.$v->id.'" data-shipping-title="'.htmlspecialchars($v->title).'" '.$checked.' >';


		if ($v->image != '') {
			echo '<span class="ph-shipping-image"><img src="'.Uri::base(true) .'/'. $v->image.'" alt="'.htmlspecialchars(strip_tags($v->title)).'" /></span>';
		}

		echo '<span class="ph-shipping-title">'.$v->title.'</span>';
		echo '</label>';
		echo '</div>';

		// Event
		if (isset($v->method) && $v->method != '') {
			$shippingParams = (int) $v->id === $currentShippingId ? $currentShippingParams : [];
			$results = EventDispatcher::dispatch(new Event\Shipping\GetShippingBranches('com_phocacart.checkout', $v, [
				'pluginname' => $v->method,
				'shippingParams' => $shippingParams,
			]));

			if (!empty($results)) {
				foreach ($results as $k2 => $v2) {
					if ($v2 != false && isset($v2['content']) && $v2['content'] != '') {
						echo $v2['content'];
					}
				}
			}
		}

		if ($t['display_shipping_desc'] && $v->description != '') {
			echo '<div class="ph-checkout-shipping-desc">'.HTMLHelper::_('content.prepare', $v->description).'</div>';
		}
		echo '</div>';

		echo '<div class="'.$s['c']['col.xs12.sm6.md6'].' ph-shipping-price-box">';
		echo '<div class="radio">';

		// We can hide netto and tax by tax method
		$displayPriceItems = Price::displayPriceItems($priceI, 'checkoutshipping');
		if ($displayPriceItems['tax'] == 0) {
			$priceI['taxformat'] = '';
		}
		if ($displayPriceItems['netto'] == 0) {
			$priceI['nettoformat'] = '';
		}


		echo '<div class="'.$s['c']['row'].'">';
		if ($t['zero_shipping_price'] == 0 && $priceI['zero'] == 1) {
			// Display blank price field
		} else if ($t['zero_shipping_price'] == 2 && $priceI['zero'] == 1) {
			// Display free text
			echo '<div class="'.$s['c']['col.xs12.sm8.md8'].' ph-checkout-shipping-free-txt"></div>';
			echo '<div class="'.$s['c']['col.xs12.sm4.md4'].' ph-checkout-shipping-free">'.Text::_('COM_PHOCACART_FREE').'</div>';
		} else {
			if ($priceI['nettoformat'] == $priceI['bruttoformat']) {

			} else if ($priceI['nettoformat'] != '') {
				echo '<div class="'.$s['c']['col.xs12.sm8.md8'].' ph-checkout-shipping-netto-txt">'.$priceI['nettotxt'].'</div>';
				echo '<div class="'.$s['c']['col.xs12.sm4.md4'].' ph-checkout-shipping-netto">'.$priceI['nettoformat'].'</div>';
			}

			if ($priceI['taxformat'] != '') {
				echo '<div class="'.$s['c']['col.xs12.sm8.md8'].' ph-checkout-shipping-tax-txt">'.$priceI['taxtxt'].'</div>';
				echo '<div class="'.$s['c']['col.xs12.sm4.md4'].' ph-checkout-shipping-tax">'.$priceI['taxformat'].'</div>';
			}

			if ($priceI['bruttoformat'] != '') {
				echo '<div class="'.$s['c']['col.xs12.sm8.md8'].' ph-checkout-shipping-brutto-txt">'.$priceI['bruttotxt'].'</div>';
				echo '<div class="'.$s['c']['col.xs12.sm4.md4'].' ph-checkout-shipping-brutto">'.$priceI['bruttoformat'].'</div>';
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

		echo '</div>'; // end checkout shipping item

	}

	//echo '<div class="ph-cb"></div>';

	echo '</div>';// end shipping items box
	//echo '</div>';// end shipping row

	//echo '<div class="ph-cb"></div>';

	if ($isOpc) {
		echo '<div class="ph-checkout-shipping-save" hidden><button type="button" class="ph-btn" data-ph-opc-validation-trigger="shipping"></button></div>';
		echo '<noscript><div class="'.$s['c']['col.xs12.sm12.md12'].'"><div class="'.$s['c']['pull-right'].' ph-checkout-shipping-save">';
		echo '<button class="'.$s['c']['btn.btn-primary.btn-sm'].' ph-btn">'.RenderIcon::icon($s['i']['save'], '', ' ') .Text::_('COM_PHOCACART_CHECKOUT_SHIPPING_SAVE').'</button>';
		echo '</div></div></noscript>';
	} else {
		echo '<div class="'.$s['c']['col.xs12.sm12.md12'].'">';
		echo '<div class="'.$s['c']['pull-right'].' ph-checkout-shipping-save">';
		echo '<button class="'.$s['c']['btn.btn-primary.btn-sm'].' ph-btn">'.RenderIcon::icon($s['i']['save'], '', ' ') .Text::_('COM_PHOCACART_CHECKOUT_SHIPPING_SAVE').'</button>';
		echo '</div>';
		echo '</div>';
	}

	//echo '<div class="ph-cb"></div>';

	echo '</div>'."\n";// end box action

	echo '<input type="hidden" name="task" value="checkout.saveshipping" />'. "\n";
	echo '<input type="hidden" name="tmpl" value="component" />';
	echo '<input type="hidden" name="option" value="com_phocacart" />'. "\n";
	echo '<input type="hidden" name="return" value="'.$t['actionbase64'].'" />'. "\n";
	echo HTMLHelper::_('form.token');
	echo '</form>'. "\n";

	echo '</div>';// end box shipping


?>
