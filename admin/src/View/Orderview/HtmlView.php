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
use Phoca\Component\Phocacart\Administrator\Order\OrderRender;
use Phoca\Component\Phocacart\Administrator\Render\RenderAdminmedia;
use Phoca\Component\Phocacart\Administrator\Render\RenderAdminview;
use Phoca\Component\Phocacart\Administrator\Utils\Utils;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Factory;
// jimport( 'joomla.application.component.view' );
class HtmlView extends BaseHtmlView
{
	public function display($tpl = null) {

		$app			= Factory::getApplication();
		$this->t		= Utils::setVars('orderview');
		$this->r		= new RenderAdminview();
		$id				= $app->getInput()->get('id', 0, 'int');
		$type			= $app->getInput()->get('type', 0, 'int');
		$format			= $app->getInput()->get('format', '', 'string');

		$order	= new OrderRender();
		$o = $order->render($id, $type, $format);
		echo $o;



		$media = new RenderAdminmedia();

		parent::display($tpl);
	}

}
?>
