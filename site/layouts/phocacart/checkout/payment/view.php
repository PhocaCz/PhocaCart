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


	$d['status']	= 'finished';
	// Payment is added and goes to confirm
	// ONLY DISPLAY - pamyent method was added and user don't want to edit it

	echo '<div class="ph-checkout-box-payment ph-checkout-box-status-'.$d['status'].'">';

	// Header
	echo $layoutStep->render($d + [
		'headerClass' => 'ph-checkout-box-header',
		'id'          => 'phcheckoutpaymentview',
		'title'       => $t['np'] . '. ' . Text::_('COM_PHOCACART_PAYMENT_OPTIONS'),
	]);


	echo '<form action="'.$t['linkcheckout'].'" method="post" class="'.$s['c']['form-horizontal.form-validate'].'" role="form" id="phCheckoutPayment">';
	echo '<div id="ph-request-message" style="display:none"></div>';

	// Body
	echo '<div class="'.$s['c']['row'].' ph-checkout-box-action">';

	echo '<div class="'.$s['c']['col.xs12.sm12.md12'].' ph-checkout-payment-row" id="phPaymentMethods" >';
	echo '<div class="ph-box-header">'.Text::_('COM_PHOCACART_PAYMENT_METHODS').'</div>';
	echo '</div>';

	if (isset($t['paymentmethod']) && isset($t['paymentmethod']['title']) && $t['paymentmethod']['title'] != '') {

		//echo '<div class="'.$s['c']['row'].'">';
		echo '<div class="'.$s['c']['col.xs12.sm8.md8'].' ph-checkout-payment-row-item">';

		if (isset($t['paymentmethod']['image']) && $t['paymentmethod']['image'] != '') {
			echo '<div class="ph-payment-image"><img src="'.Uri::base(true) .'/'. $t['paymentmethod']['image'].'" alt="'.htmlspecialchars(strip_tags($t['paymentmethod']['title'])).'" /></div>';
		}

		echo '<div class="ph-payment-title">'.$t['paymentmethod']['title'].'</div>';

		if ($t['display_payment_desc'] && $t['paymentmethod']['description'] != '') {
			echo '<div class="ph-checkout-payment-desc">'.HTMLHelper::_('content.prepare', $t['paymentmethod']['description']).'</div>';
		}

		echo '</div>';

		echo '<div class="'.$s['c']['col.xs12.sm4.md4'].'">';
		if ($a->paymentdisplayeditbutton) {
            echo '<div class="'.$s['c']['pull-right'].' ph-checkout-payment-edit">';
            echo '<button class="'.$s['c']['btn.btn-success.btn-sm'].' ph-btn">';
			//echo '<span class="' . $s['i']['edit'] . '"></span> ';
			echo RenderIcon::icon($s['i']['edit'], '', ' ');
			echo Text::_('COM_PHOCACART_EDIT_PAYMENT') . '</button>';
            echo '</div>';
        }
		echo '</div>';
		//echo '</div>'; // end checkout_payment_row_display

	}
	//echo '<div class="ph-cb"></div>';
	echo '</div>';// end Body
	//echo '<div class="ph-cb"></div>'."\n";// end row action

	//echo '</div>'."\n";// end box action

	echo '<input type="hidden" name="paymentedit" value="1" />';
	//echo '<input type="hidden" name="tmpl" value="component" />';
	echo '<input type="hidden" name="option" value="com_phocacart" />'. "\n";
	echo '<input type="hidden" name="return" value="'.$t['actionbase64'].'" />'. "\n";
	echo HTMLHelper::_('form.token');
	echo '</form>'. "\n";
    //echo '</div>';// end checkout box row

	echo '</div>';// end box payment

// PAYMENT EDIT
?>
