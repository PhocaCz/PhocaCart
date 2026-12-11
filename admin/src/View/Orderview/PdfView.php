<?php
/* @package Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */
namespace Phoca\Component\Phocacart\Administrator\View\Orderview;



defined('_JEXEC') or die();
use Phoca\Component\Phocacart\Administrator\Order\Order;
use Phoca\Component\Phocacart\Administrator\Order\OrderRender;
use Phoca\Component\Phocacart\Administrator\Render\RenderAdminmedia;
use Phoca\Component\Phocacart\Administrator\Render\RenderAdminview;
use Phoca\Component\Phocacart\Administrator\Utils\Utils;
use Joomla\CMS\MVC\View\HtmlView;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
// jimport( 'joomla.application.component.view' );
class PdfView extends HtmlView
{

	protected $t;
	protected $r;

	public function display($tpl = null) {


		$app			= Factory::getApplication();
		$this->t		= Utils::setVars('orderview');
		$this->r		= new RenderAdminview();
		$id				= $app->getInput()->get('id', 0, 'int');
		$type			= $app->getInput()->get('type', 0, 'int');
		$format			= $app->getInput()->get('format', '', 'string');

		$orderBillingData	= Order::getOrderBillingData($id);




		$paramsC 		= Utils::getComponentParameters();
		//$invoice_prefix	= $paramsC->get( 'invoice_prefix', '');

		$order	= new OrderRender();
		$o = $order->render($id, $type, $format);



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

		// Set title here, if customized in pdf plugin parameters, it overwrites this title - this is only default title
		$this->document->setTitle($title);

		echo $o;

		// PDF document name
		$this->document->setName($title);


		//$media = new RenderAdminmedia();

		//parent::display($tpl);
	}

}
?>
