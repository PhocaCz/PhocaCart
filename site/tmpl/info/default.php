<?php
/* @package Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */

use Joomla\CMS\HTML\HTMLHelper;
use Phoca\Component\Phocacart\Administrator\Dispatcher\EventDispatcher;
use Phoca\Component\Phocacart\Administrator\Event;

defined('_JEXEC') or die();
use Phoca\Component\Phocacart\Administrator\Payment\Payment;
use Phoca\Component\Phocacart\Administrator\Render\RenderFront;
use Phoca\Component\Phocacart\Administrator\Shipping\Shipping;
use Phoca\Component\Phocacart\Administrator\Text\Text as PhocaText;
use Phoca\Component\Phocacart\Administrator\Utils\UtilsInfo;
use Joomla\CMS\Language\Text;
echo '<div id="ph-pc-info-box" class="pc-view pc-info-view'.$this->p->get( 'pageclass_sfx' ).'">';

echo RenderFront::renderHeader(array(Text::_('COM_PHOCACART_INFO')));

if ( $this->t['info_view_description'] != '') {
	echo '<div class="ph-desc">'. $this->t['info_view_description']. '</div>';
}


// Run view event, for conversions
$results = EventDispatcher::dispatch(new Event\View\Info\DisplayContent('com_phocacart.info', $this->t['infodata'], $this->t['infoaction']));
if (!empty($results)) {
	foreach ($results as $k => $v) {
		if ($v != false && isset($v['content']) && $v['content'] != '') {
			echo '<div class="ph-info-view-content">'.$v['content'].'</div>';
		}
	}
}

switch($this->t['infoaction']) {
	case 1:
		// ORDER PROCESSED - STANDARD PRODUCTS (ORDER/NO DOWNLOAD)
		echo $this->loadTemplate('order_nodownload');
	break;

	case 2:
		// ORDER PROCESSED - DOWNLOADABLE ITEMS (No payment made, display only information about possible downloads) (ORDER/DOWNLOAD)
		echo $this->loadTemplate('order_download');
	break;

	case 3:
		// ORDER PROCESSED - STANDARD PRODUCTS - PAYMENT MADE (PAYMENT/NO DOWNLOAD)
		echo $this->loadTemplate('payment_nodownload');
	break;

	case 4:
		// ORDER PROCESSED - DOWNLOADABLE ITEMS - PAYMENT MADE (Payment made, link to download could be possible) (PAYMENT/DOWNLOAD)
		echo $this->loadTemplate('payment_download');
	break;

	case 5:
		// PAYMENT CANCELED
		echo $this->loadTemplate('payment_canceled');
	break;
}

// Display Shipping Method Info Description
if (isset($this->t['infodata']['shipping_id']) && (int)$this->t['infodata']['shipping_id'] > 0) {

    $shippingDescription = Shipping::getInfoDescriptionById((int)$this->t['infodata']['shipping_id']);
    if ($shippingDescription != '') {

        if ($this->t['preparereplace']) {
            $shippingDescription = PhocaText::completeText($shippingDescription, $this->t['preparereplace'], 1);
        }
        echo '<div class="ph-info-shipping-description">'.HTMLHelper::_('content.prepare', $shippingDescription).'</div>';
    }

}

// Run shipping method event
if (isset($this->t['infodata']['shipping_method']) && $this->t['infodata']['shipping_method'] != '') {
	$results = EventDispatcher::dispatch(new Event\Shipping\InfoViewDisplayContent($this->t['infodata'], [
		'pluginname' => $this->t['infodata']['shipping_method'],
	]));

	if (!empty($results)) {
		foreach ($results as $k => $v) {
			if ($v != false && isset($v['content']) && $v['content'] != '') {
				echo '<div class="ph-info-shipping-content">'.$v['content'].'</div>';
			}
		}
	}
}

// Display Payment Method Info Description
if (isset($this->t['infodata']['payment_id']) && (int)$this->t['infodata']['payment_id'] > 0) {
    $paymentDescription = Payment::getInfoDescriptionById((int)$this->t['infodata']['payment_id']);
    if ($paymentDescription != '') {

        if ($this->t['preparereplace']) {
            $paymentDescription = PhocaText::completeText($paymentDescription, $this->t['preparereplace'], 1);
        }

        echo '<div class="ph-info-payment-description">'.HTMLHelper::_('content.prepare', $paymentDescription).'</div>';
    }
}

// Run payment method event
if (isset($this->t['infodata']['payment_method']) && $this->t['infodata']['payment_method'] != '') {
	$results = EventDispatcher::dispatch(new Event\Payment\InfoViewDisplayContent($this->t['infodata'], [
		'pluginname' => $this->t['infodata']['payment_method'],
	]));

	if (!empty($results)) {
		foreach ($results as $k => $v) {
			if ($v != false && isset($v['content']) && $v['content'] != '') {
				echo '<div class="ph-info-payment-content">'.$v['content'].'</div>';
			}
		}
	}
}

echo '</div>';// end ph-pc-info-box
echo '<div>&nbsp;</div>';
echo UtilsInfo::getInfo();
