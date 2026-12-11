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
$isOpc = !empty($t['opc']);
$dataAddressForm = $t['dataaddressform'] ?? ['b' => '', 's' => '', 'bsch' => ''];


use Phoca\Component\Phocacart\Administrator\Render\RenderFront;
use Phoca\Component\Phocacart\Administrator\Render\RenderIcon;
use Joomla\CMS\Layout\FileLayout;
use Joomla\CMS\Language\Text;
use Joomla\CMS\HTML\HTMLHelper;
use Phoca\Component\Phocacart\Administrator\Dispatcher\EventDispatcher;
use Phoca\Component\Phocacart\Administrator\Event;

$layoutStep = new FileLayout('phocacart.checkout.step', null, ['component' => 'com_phocacart']);
$d				= [];
$d['s']			= $s;
$d['suffix']	= $t['icon_suffix'];
$d['number']	= $t['na'];
$d['type']		= $t['checkout_icon_status'];


	$d['status']	= 'pending';

	echo '<div class="ph-checkout-box-address ph-checkout-box-status-'.$d['status'].'">';

	echo $layoutStep->render($d + [
		'headerClass' => 'ph-checkout-box-header',
		'id'          => 'phcheckoutaddressedit',
		'title'       => $t['na'] . '. ' . Text::_('COM_PHOCACART_BILLING_AND_SHIPPING_ADDRESS'),
	]);

	echo '<form action="'.$t['linkcheckout'].'" method="post" class="'.$s['c']['form-horizontal.form-validate'].'" role="form" id="phCheckoutAddress">';
	echo '<div id="ph-request-message" style="display:none"></div>';

	// Body
	echo '<div class="'.$s['c']['row'].' ph-checkout-box-action">';

	$results = EventDispatcher::dispatch(new Event\View\Checkout\InsideAddressAfterHeader('com_phocacart.checkout', $data));
	if (!empty($results)) {
		echo '<div class="'.$s['c']['col.xs12.sm12.md12'].'">';
		echo trim(implode("\n", $results));
		echo '</div>';
	}

	if ($t['checkout_edit_address_desc'] > 0) {
		echo '<div class="'.$s['c']['col.xs12.sm12.md12'].'">';
		echo RenderFront::renderArticle($t['checkout_edit_address_desc']);
		echo '</div>';
	}


	echo '<div class="'.$s['c']['col.xs12.sm6.md6'].' ph-checkout-billing-row'.($isOpc ? ' ph-opc-billing-address' : '').'" id="phBillingAddress" >';

	if ($dataAddressForm['b'] != '') {
		echo '<div class="ph-box-header">'.Text::_('COM_PHOCACART_BILLING_ADDRESS').'</div>';
		echo $dataAddressForm['b'];
	}
	echo '</div>';// end row

	if ($isOpc) {
		echo '<div class="'.$s['c']['col.xs12.sm6.md6'].' ph-checkout-shipping-row ph-opc-address-panel" id="phShippingAddress" data-ph-opc-address-panel>';
	} else {
		echo '<div class="'.$s['c']['col.xs12.sm6.md6'].' ph-checkout-shipping-row" id="phShippingAddress" >';
	}
	if ($dataAddressForm['s'] != '') {
		echo '<div class="ph-box-header">'.Text::_('COM_PHOCACART_SHIPPING_ADDRESS').'</div>';
		echo $dataAddressForm['s'];
	}
	echo '</div>';// end row

	echo '<div class="'.$s['c']['col.xs12.sm12.md12'].'">';
	echo '<div class="'.$s['c']['pull-right'].' ph-checkout-check-box">';
	if ($dataAddressForm['s'] != '' && $t['delivery_billing_same_enabled'] != -1) {
		echo '<div class="'.$s['c']['controls'].'">';
		echo '<label><input class="'.$s['c']['inputbox.checkbox'].'" type="checkbox" id="phCheckoutBillingSameAsShipping" name="phcheckoutbsas" '.$dataAddressForm['bsch'].($isOpc ? ' data-ph-opc-billing-same aria-controls="phShippingAddress" aria-expanded="'.(empty($dataAddressForm['bsch']) ? 'true' : 'false').'"' : '').' > '.Text::_('COM_PHOCACART_DELIVERY_AND_BILLING_ADDRESSES_ARE_THE_SAME').'</label>';
		echo '</div>';
	}
	echo '</div>';
	echo '</div>';


	echo '<div class="'.$s['c']['col.xs12.sm12.md12'].'">';
	echo '<div class="'.$s['c']['pull-right'].' ph-checkout-address-save">';
	if ($isOpc) {
		$addressNeedsSave = (int) ($a->addressadded ?? 0) !== 1;
		echo '<span class="ph-opc-address-save-reminder" data-ph-opc-address-unsaved role="status" aria-live="polite"'.($addressNeedsSave ? '' : ' hidden').'>';
		echo '<span class="ph-opc-address-save-icon" aria-hidden="true">!</span>';
		echo htmlspecialchars(Text::_('COM_PHOCACART_OPC_ADDRESS_SAVE_REQUIRED'), ENT_QUOTES, 'UTF-8');
		echo '</span>';
	}
	echo '<button class="'.$s['c']['btn.btn-primary.btn-sm'].'">'.RenderIcon::icon($s['i']['save'], '', ' ') .Text::_('COM_PHOCACART_CHECKOUT_ADDRESS_SAVE').'</button>';
	echo '</div>';
	echo '</div>';


	echo '</div>'."\n";// end ph-checkout-box-action


	echo '<input type="hidden" name="tmpl" value="component" />'. "\n";
	echo '<input type="hidden" name="option" value="com_phocacart" />'. "\n";
	echo '<input type="hidden" name="task" value="checkout.saveaddress" />'. "\n";
	echo '<input type="hidden" name="typeview" value="checkout" />'. "\n";
	echo '<input type="hidden" name="return" value="'.$t['actionbase64'].'" />'. "\n";
	echo HTMLHelper::_('form.token');
	echo '</form>'. "\n";

	echo '</div>';// end box address

?>
