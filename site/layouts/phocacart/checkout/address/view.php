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


	$d['status']	= 'finished';
	// User completed all items in the form

	echo '<div class="ph-checkout-box-address ph-checkout-box-status-'.$d['status'].'">';

	echo $layoutStep->render($d + [
		'headerClass' => 'ph-checkout-box-header',
		'id'          => 'phcheckoutaddressview',
		'title'       => $t['na'] . '. ' . Text::_('COM_PHOCACART_BILLING_AND_SHIPPING_ADDRESS'),
	]);
	// end Header
	echo '<form action="'.$t['linkcheckout'].'" method="post" class="'.$s['c']['form-horizontal.form-validate'].'" role="form" id="phCheckoutAddress">';
	echo '<div id="ph-request-message" style="display:none"></div>';

	// Body
	echo '<div class="'.$s['c']['row'].' ph-checkout-box-action">';

	if (isset($t['dataaddressoutput']['bsch']) && $t['dataaddressoutput']['bsch'] == 1) {

		echo '<div class="'.$s['c']['col.xs12.sm12.md12'].' ph-checkout-billing-row"  >';
		echo '<div class="ph-box-header">'.Text::_('COM_PHOCACART_BILLING_AND_SHIPPING_ADDRESS').'</div>';
		echo $t['dataaddressoutput']['b'];
		echo '</div>';// end row

		//echo '<div class="col-sm-6 col-md-6 ph-checkout-shipping-row" >';
		//echo '<div class="ph-box-header">'.Text::_('COM_PHOCACART_SHIPPING_ADDRESS').'</div>';
		//echo Text::_('COM_PHOCACART_BILLING_AND_SHIPPING_ADDRESS_IS_THE_SAME');
		//echo '</div>';

	} else {

		echo '<div class="'.$s['c']['col.xs12.sm6.md6'].' ph-checkout-billing-row"  >';
		if ($t['dataaddressoutput']['b'] != '') {
			echo '<div class="ph-box-header">'.Text::_('COM_PHOCACART_BILLING_ADDRESS').'</div>';
			echo $t['dataaddressoutput']['b'];
		}
		echo '</div>';// end row

		echo '<div class="'.$s['c']['col.xs12.sm6.md6'].' ph-checkout-shipping-row" >';
		if ($t['dataaddressoutput']['s'] != '') {
			echo '<div class="ph-box-header">'.Text::_('COM_PHOCACART_SHIPPING_ADDRESS').'</div>';
			echo $t['dataaddressoutput']['s'];
		}
		echo '</div>';
	}

	$results = EventDispatcher::dispatch(new Event\Tax\UserAddressAfterCheckoutView('com_phocacart.checkout', $data));

	if (!empty($results)) {
		foreach ($results as $k => $v) {
			if ($v != false && isset($v['content']) && $v['content'] != '') {
				echo '<div class="ph-info-view-content">'.$v['content'].'</div>';
			}
		}
	}

	echo '<div class="'.$s['c']['col.xs12.sm12.md12'].'">';
	echo '<div class="'.$s['c']['pull-right'].' ph-checkout-address-edit">';
	echo '<button class="'.$s['c']['btn.btn-success.btn-sm'].' ph-btn">';
	//echo '<span class="'.$s['i']['edit'].'"></span> ';
	echo RenderIcon::icon($s['i']['edit'], '', ' ');
	echo Text::_('COM_PHOCACART_EDIT_ADDRESS').'</button>';
	echo '</div>';
	echo '</div>';


	echo '</div>'; // end ph-checkout-box-action




	echo '<input type="hidden" name="addressedit" value="1" />';
	echo '<input type="hidden" name="option" value="com_phocacart" />'. "\n";
	//echo '<input type="hidden" name="task" value="checkout.editaddress" />'. "\n";
	//echo '<input type="hidden" name="return" value="'.$t['actionbase64'].'" />'. "\n";
	echo HTMLHelper::_('form.token');
	echo '</form>'. "\n";

	echo '</div>';// end box address

?>
