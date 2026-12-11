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
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
// jimport( 'joomla.application.component.view');
class HtmlView extends BaseHtmlView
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

		$orderGuestAccess	= $this->p->get( 'order_guest_access', 0 );

		if ($orderGuestAccess == 0) {
			$token = '';
		}
		$order	= new OrderRender();
		$o = $order->render($id, $type, $format, $token, $pos);

		$media = RenderMedia::getInstance('main');
		$this->_prepareDocument($id);
		echo $o;

	}

	protected function _prepareDocument(int $orderId) {
		$orderNo = Order::getOrderNumber($orderId);
		RenderFront::prepareDocument($this->document, $this->p, false, false, Text::sprintf('COM_PHOCACART_ORDER_NO', $orderNo));
	}
}

