<?php
/* @package Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */
namespace Phoca\Component\Phocacart\Administrator\View\Couponview;



defined('_JEXEC') or die();
use Phoca\Component\Phocacart\Administrator\Coupon\Coupon;
use Phoca\Component\Phocacart\Administrator\Order\OrderRender;
use Phoca\Component\Phocacart\Administrator\Price\Price;
use Phoca\Component\Phocacart\Administrator\Render\RenderAdminmedia;
use Phoca\Component\Phocacart\Administrator\Render\RenderAdminview;
use Phoca\Component\Phocacart\Administrator\Utils\Utils;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Factory;
use Joomla\CMS\Layout\FileLayout;
use Joomla\CMS\Language\Text;
use Joomla\CMS\HTML\HTMLHelper;
// jimport( 'joomla.application.component.view' );
class HtmlView extends BaseHtmlView
{
	public function display($tpl = null) {

		$app			= Factory::getApplication();
		$this->t		= Utils::setVars('couponview');
		$this->r		= new RenderAdminview();
		$id				= $app->getInput()->get('id', 0, 'int');
		$format			= $app->getInput()->get('format', '', 'string');

		/*$order	= new OrderRender();
		$o = $order->render($id, $type, $format);
		echo $o;*/


		$layoutG	= new FileLayout('gift_voucher', null, array('component' => 'com_phocacart', 'client' => 0));

		$price = new Price();
		$gift = Coupon::getGiftByCouponId($id);
		$d               = $gift;
		$d['typeview']   = 'Coupon';
		$d['product_id'] = $gift['gift_product_id'];

		$d['discount']   = $price->getPriceFormat($gift['discount']);
		//$d['valid_from'] = HTMLHelper::date($gift['valid_from'], Text::_('DATE_FORMAT_LC3'));
		//$d['valid_to']   = HTMLHelper::date($gift['valid_to'], Text::_('DATE_FORMAT_LC3'));

		if ($gift['valid_from'] == '' || $gift['valid_from'] == '0000-00-00 00:00:00') {
			$d['valid_from'] = '';
		} else {
			$d['valid_from'] = HTMLHelper::date($gift['valid_from'], Text::_('DATE_FORMAT_LC3'));
		}

		if ($gift['valid_to'] == '' || $gift['valid_to'] == '0000-00-00 00:00:00') {
			$d['valid_to'] = '';
		} else {
			$d['valid_to'] = HTMLHelper::date($gift['valid_to'], Text::_('DATE_FORMAT_LC3'));
		}



		$d['format']     = 'html';

		echo $layoutG->render($d);

		$media = new RenderAdminmedia();

		parent::display($tpl);
	}

}
?>
