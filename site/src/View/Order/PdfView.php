<?php
/* @package Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */
namespace Phoca\Component\Phocacart\Site\View\Order;



defined('_JEXEC') or die();
use Phoca\Component\Phocacart\Administrator\Order\Order;
use Phoca\Component\Phocacart\Administrator\Order\OrderRender;
use Phoca\Component\Phocacart\Administrator\Render\RenderFront;
use Phoca\Component\Phocacart\Administrator\Render\RenderMedia;
use Phoca\Component\Phocacart\Administrator\Render\RenderStyle;
use Joomla\CMS\MVC\View\HtmlView;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
// jimport( 'joomla.application.component.view');
class PdfView extends HtmlView
{
	protected $t;
	protected $r;
	protected $p;
	protected $u;
	protected $s;
	public function display($tpl = null) {

		$app				= Factory::getApplication();
		$this->p 			= $app->getParams();
		$this->s            = RenderStyle::getStyles();
		$id					= $app->getInput()->get('id', 0, 'int');
		$type				= $app->getInput()->get('type', 0, 'int');
		$format				= $app->getInput()->get('format', '', 'string');
		$token				= $app->getInput()->get('o', '', 'string');
		$pos				= $app->getInput()->get('pos', '', '0');

		$orderBillingData	= Order::getOrderBillingData($id);


		//$invoice_prefix		= $this->p->get( 'invoice_prefix', '');
		$orderGuestAccess	= $this->p->get( 'order_guest_access', 0 );

		if ($orderGuestAccess == 0) {
			$token = '';
		}
		$order	= new OrderRender();
		$o = $order->render($id, $type, $format, $token, $pos);

		//$media = RenderMedia::getInstance('main');

		switch($type) {
			case 2:
				$invoiceNumber	= Order::getInvoiceNumber($id, $orderBillingData['date'], $orderBillingData['invoice_number']);
				$title			= Text::_('COM_PHOCACART_INVOICE_NR'). ': '. $invoiceNumber;
			break;
			case 1:
			case 3:
			default:
				$orderNumber	= Order::getOrderNumber($id, $orderBillingData['date'], $orderBillingData['order_number']);
				$title			= Text::_('COM_PHOCACART_ORDER_NR'). ': '. $orderNumber;
			break;
		}

		$this->document->setTitle($title);

		echo $o;

		// PDF document name
		$this->document->setName($title);

	}

	protected function _prepareDocument() {
		RenderFront::prepareDocument($this->document, $this->p);
	}
}
?>
