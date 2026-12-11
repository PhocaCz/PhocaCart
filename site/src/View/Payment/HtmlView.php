<?php
/* @package Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */
namespace Phoca\Component\Phocacart\Site\View\Payment;



defined('_JEXEC') or die();
use Phoca\Component\Phocacart\Administrator\Order\OrderView;
use Phoca\Component\Phocacart\Administrator\Payment\Payment;
use Phoca\Component\Phocacart\Administrator\Render\RenderFront;
use Phoca\Component\Phocacart\Administrator\Render\RenderMedia;
use Phoca\Component\Phocacart\Administrator\User\User as PhocaUser;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Factory;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Language\Text;
use Phoca\Component\Phocacart\Administrator\Dispatcher\EventDispatcher;
use Phoca\Component\Phocacart\Administrator\Event;
// jimport( 'joomla.application.component.view');
class HtmlView extends BaseHtmlView
{
	protected $t;
	protected $r;
	protected $p;
	protected $u;

	function display($tpl = null) {


		$document					= Factory::getApplication()->getDocument();
		$app						= Factory::getApplication();
		$uri 						= Uri::getInstance();
		$this->u					= PhocaUser::getUser();
		$this->p					= $app->getParams();

		$session 					= Factory::getSession();
		$this->t['proceedpayment'] 	= $session->get('proceedpayment', array(), 'phocaCart');

		$order 			= new OrderView();
		$payment		= new Payment();

		$id				= 0;
		if (isset($this->t['proceedpayment']['orderid'])) {
			$id	= (int)$this->t['proceedpayment']['orderid'];
		}

		if ($id > 0) {

			$o['common']	= $order->getItemCommon($id);
			$o['bas']		= $order->getItemBaS($id, 1);
			$o['products'] 	= $order->getItemProducts($id);
			$o['total'] 	= $order->getItemTotal($id);
			$o['productdiscounts'] 	= $order->getItemProductDiscounts($id);


			$form = '';
			if (isset($o['common']->payment_id) && (int)$o['common']->payment_id > 0) {
				$paymentO = $payment->getPaymentMethod((int)$o['common']->payment_id );

				if (isset($paymentO->method)) {
					EventDispatcher::dispatch(new Event\Payment\BeforeSetPaymentForm($form, $this->p, $paymentO->params, $o, [
						'pluginname' => $paymentO->method,
					]));
				}
			}

			//$session->set('proceedpayment', array(), 'phocaCart');
			$this->t['o'] = $form;
		} else {
			// No order set, no payment - this should not happen but if, then just repeat thank you
			//$this->t['o'] =  '<div>'.Text::_('COM_PHOCACART_ORDER_SUCCESSFULLY_PROCESSED').'</div>';
			$this->t['o'] = '';
		}

		$media = RenderMedia::getInstance('main');
		$media->loadBase();
        $media->loadSpec();
		$this->_prepareDocument();
		parent::display($tpl);
	}

	protected function _prepareDocument() {
		RenderFront::prepareDocument($this->document, $this->p, false, false, Text::_('COM_PHOCACART_PAYMENT'));
	}
}
?>
