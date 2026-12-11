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
namespace Phoca\Component\Phocacart\Administrator\Order;



defined('_JEXEC') or die();
use Phoca\Component\Phocacart\Administrator\Log\Log as PhocaLog;
use Phoca\Component\Phocacart\Administrator\Order\OrderView;
use Phoca\Component\Phocacart\Administrator\Pos\Pos;
use Phoca\Component\Phocacart\Administrator\Price\Price;
use Phoca\Component\Phocacart\Administrator\Text\Text as PhocaText;
use Phoca\Component\Phocacart\Administrator\User\User as PhocaUser;
use Phoca\Component\Phocacart\Administrator\Utils\Utils;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\FileLayout;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Factory;

class OrderRender
{
	public function __construct() {}

	public function render($id, $type = 1, $format = 'html', $token = '', $pos = 0) {

		$paramsC 					= Utils::getComponentParameters();


		// If frontend user orders: user login needed or token
		// If frontend POS: vendor login needed

		// isPosView - we are directly in POS view
		// $pos - we are not in POS view but we ask order view from pos view

		if (($pos && !Pos::isPosEnabled()) && Pos::isPosView() && !Pos::isPosEnabled()) {
			die (Text::_('COM_PHOCACART_POS_IS_DISABLED'));
		}

		if ($id < 1) {
			return Text::_('COM_PHOCACART_ERROR_NO_ORDER_FOUND');
		}

		$d 					= [];
		$d['params'] 		= Utils::getComponentParameters();
		$d['type']			= $type;
		$d['format']		= $format;

		$layout 			= new FileLayout('order', null, array('client' => 0));
		$defaultTemplate 	= Utils::getDefaultTemplate();

		if ($defaultTemplate != '') {
			$layout->addIncludePath(JPATH_SITE . '/templates/'.$defaultTemplate.'/html/layouts/com_phocacart');
		}

		/** @var CMSWebApplicationInterface $app */
$app = Factory::getApplication();
        $wa = $app->getDocument()->getWebAssetManager();
		$wa->registerAndUseStyle('com_phocacart.main', 'com_phocacart/main.css', array('version' => 'auto'));
		//HTMLHelper::stylesheet('media/com_phocacart/css/main.css' );

		$order			= new OrderView();
		$d['common']	= $order->getItemCommon($id);
		$d['price'] 	= new Price();

        $pdf_invoice_qr_code = ($d['common']->currency_pdf_invoice_qr_code ?? '') !== '' ? $d['common']->currency_pdf_invoice_qr_code : $paramsC->get( 'pdf_invoice_qr_code', '' );
        $pdf_invoice_qr_code = PhocaText::removeQrCodeVariables($pdf_invoice_qr_code);

        $d['price']->setCurrency($d['common']->currency_id);




		// Access rights actions ignored in administration
		if (!$app->isClient('administrator')){

			if ($pos || Pos::isPosView()) {
				$user	= $vendor = $ticket = $unit = $section = [];
				$dUser 	= PhocaUser::defineUser($user, $vendor, $ticket, $unit, $section, 1);

				if ((int)$vendor->id < 1) {
					PhocaLog::add(2, 'Render Order - ERROR', (int)$id, Text::_('COM_PHOCACART_ERROR_NO_ORDER_FOUND') . 'Vendor not found (1)');
					die (Text::_('COM_PHOCACART_ERROR_NO_ORDER_FOUND'));
				}
				if (!isset($d['common']->vendor_id)) {
					PhocaLog::add(2, 'Render Order - ERROR', (int)$id, Text::_('COM_PHOCACART_ERROR_NO_ORDER_FOUND') . 'Vendor not found (2)');
					die (Text::_('COM_PHOCACART_ERROR_NO_ORDER_FOUND'));
				}
				if ($vendor->id != $d['common']->vendor_id) {
					PhocaLog::add(2, 'Render Order - ERROR', (int)$id, Text::_('COM_PHOCACART_ERROR_NO_ORDER_FOUND') . 'Vendor doesn\'t match');
					die (Text::_('COM_PHOCACART_ERROR_NO_ORDER_FOUND'));
				}


			} else {
				$user = PhocaUser::getUser();


				// Frontend displaying rules
				// Frontend, view = orders view or view = order view
				// Order status can prevent from displaying some documents (can be set for each order status, parameter: orders_view_diplay
				// So this rules only applies to frontend orders or order view (and of course then all other rules are applied too, like user or token
				$app				= Factory::getApplication();
				$view				= $app->getInput()->get('view', '', 'string');
				$option				= $app->getInput()->get('option', '', 'string');

				$displayInOrderView = true;
				if ($option == 'com_phocacart' && ($view == 'orders' || $view == 'order')) {
					$displayDocument = json_decode($d['common']->ordersviewdisplay, true);
					if (!in_array($type, $displayDocument)) {
						$displayInOrderView = false;
					}
				}




				// We are in orders/order view and order status cannot display current document
				if ($displayInOrderView == false) {
					PhocaLog::add(2, 'Render Order - ERROR', (int)$id, Text::_('COM_PHOCACART_ERROR_NO_ORDER_FOUND') . 'Order status does not allow this document to be displayed in Order/Orders View');
					die (Text::_('COM_PHOCACART_ERROR_NO_ORDER_FOUND'));
				}

				if ((int)$user->id < 1 && $token == '') {
					PhocaLog::add(2, 'Render Order - ERROR', (int)$id, Text::_('COM_PHOCACART_ERROR_NO_ORDER_FOUND') . 'User not found (1)');

					// Add some debug here including debug_print_backtrace(); too see the flow which comes to this error - if from status or from view

					die (Text::_('COM_PHOCACART_ERROR_NO_ORDER_FOUND'));
				}
				if (!isset($d['common']->user_id) && $token == '') {
					PhocaLog::add(2, 'Render Order - ERROR', (int)$id, Text::_('COM_PHOCACART_ERROR_NO_ORDER_FOUND') . 'User not found (2)');
					die (Text::_('COM_PHOCACART_ERROR_NO_ORDER_FOUND'));
				}
				if ($user->id != $d['common']->user_id && $token == '') {
					PhocaLog::add(2, 'Render Order - ERROR', (int)$id, Text::_('COM_PHOCACART_ERROR_NO_ORDER_FOUND') . 'User doesn\'t match');
					die (Text::_('COM_PHOCACART_ERROR_NO_ORDER_FOUND'));
				}
				if ((int)$user->id < 1 && $token != '' && ($token != $d['common']->order_token)) {
					PhocaLog::add(2, 'Render Order - ERROR', (int)$id, Text::_('COM_PHOCACART_ERROR_NO_ORDER_FOUND') . 'Token doesn\'t match');
					die (Text::_('COM_PHOCACART_ERROR_NO_ORDER_FOUND'));
				}
			}

		}

		$d['bas']				= $order->getItemBaS($id, 1);
		$d['products'] 			= $order->getItemProducts($id);
		$d['discounts']			= $order->getItemProductDiscounts($id, 0);
		$d['total'] 			= $order->getItemTotal($id, 1);
		$d['taxrecapitulation'] = $order->getItemTaxRecapitulation($id);

		// Prepare variables for possible replace in different text parts, e.g.:
        // - QR code on invoice
        // - TOP, BOTTOM, MIDDLE Description
        // user per function: PhocaText::completeText($pdf_invoice_qr_code, $d['preparereplace'], 1);
		$d['preparereplace']    = PhocaText::prepareReplaceText($order, $id, $d['common'], $d['bas']);

		// QR code can be rendered even outsite PDF
		$d['qrcode'] 	= PhocaText::completeText($pdf_invoice_qr_code, $d['preparereplace'], 1);
		if ($type == 2 && $format == 'pdf') {
			//$d['qrcode'] 	= PhocaText::completeText($pdf_invoice_qr_code, $d['preparereplace'], 1);
			/*if (isset($d['bas']['b'])) {
				$d['qrcode'] 	= PhocaText::completeTextFormFields($d['qrcode'], $d['bas']['b'], 1);
			}
			if (isset($d['bas']['s'])) {
				$d['qrcode'] = PhocaText::completeTextFormFields($d['qrcode'], $d['bas']['s'], 2);
			}*/

			if (!isset($d['bas']['b'])) {
				$d['bas']['b'] = [];
			}

			if (!isset($d['bas']['s'])) {
				$d['bas']['s'] = [];
			}

			if (isset($d['bas']['s'])) {
				$d['qrcode'] = PhocaText::completeTextFormFields($d['qrcode'], $d['bas']['b'], $d['bas']['s']);
			}
		}

		return $layout->render($d);
	}
}
