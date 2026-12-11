<?php
/* @package Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */

namespace Phoca\Component\Phocacart\Administrator\View\Editbulkprice;




defined( '_JEXEC' ) or die();
use Phoca\Component\Phocacart\Administrator\Price\PriceBulkprice;
use Phoca\Component\Phocacart\Administrator\Render\RenderAdminmedia;
use Phoca\Component\Phocacart\Administrator\Render\RenderAdminview;
use Phoca\Component\Phocacart\Administrator\Utils\Utils;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Session\Session;
// jimport( 'joomla.application.component.view' );
class HtmlView extends BaseHtmlView
{
	protected $t;
	protected $r;
	protected $item;
	protected $itemhistory;
	protected $id;
	protected $type;
	function display($tpl = null) {

		$app	= Factory::getApplication();
		$id		= $app->getInput()->get('id', 0, 'int');
		$status	= $app->getInput()->get('status', 0, 'int');// 0 inactive - make run, 1 active - make revert


		Factory::getDocument()->addScriptOptions('phLang', array(
			'COM_PHOCACART_CLOSE' => Text::_('COM_PHOCACART_CLOSE'))
		);


		Factory::getDocument()->addScriptOptions('phVars', array('token' => Session::getFormToken(), 'urlbulkprice' => Uri::base(true).'/index.php?option=com_phocacart&format=json&'. Session::getFormToken().'=1'));

		$this->r				= new RenderAdminview();
		$this->item				= PriceBulkprice::getItem($id);
		if ($status == 0) {
			$this->t				= Utils::setVars('run');
		} else if($status == 1) {
			$this->t				= Utils::setVars('revert');
		} else {
			echo '<div>'.Text::_('COM_PHOCACART_ERROR_NO_STATUS_DEFINED').'</div>';
			return;
		}




		$media = new RenderAdminmedia();
		$wa = $app->getDocument()->getWebAssetManager();
		$wa->registerAndUseScript('com_phocacart.phocacartbulkpriceadmin', 'media/com_phocacart/js/administrator/phocacartbulkpriceadmin.js', ['version' => 'auto']);

		parent::display($tpl);
	}
}
?>
