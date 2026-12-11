<?php
/* @package Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */
namespace Phoca\Component\Phocacart\Administrator\View\Edittax;



defined( '_JEXEC' ) or die();
use Phoca\Component\Phocacart\Administrator\Render\RenderAdminmedia;
use Phoca\Component\Phocacart\Administrator\Render\RenderAdminview;
use Phoca\Component\Phocacart\Administrator\Utils\Utils;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Factory;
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

		$app				= Factory::getApplication();
		$this->id			= $app->getInput()->get('id', 0, 'int');
		$this->type			= $app->getInput()->get('type', 1, 'int');// 1 country, 2 region

		if ($this->type == 1) {
			$this->t				= Utils::setVars('country');
			$this->r				= new RenderAdminview();
			$this->item				= $this->get('Data');
			$this->itemcountrytax	= $this->get('CountryTaxData');
		} else {
			$this->t				= Utils::setVars('region');
			$this->r				= new RenderAdminview();
			$this->item				= $this->get('Data');
			$this->itemcountrytax	= $this->get('RegionTaxData');
		}




		$media = new RenderAdminmedia();

		parent::display($tpl);
	}
}
?>
