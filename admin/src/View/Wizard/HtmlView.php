<?php
/* @package Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */
namespace Phoca\Component\Phocacart\Administrator\View\Wizard;



defined( '_JEXEC' ) or die();
use Phoca\Component\Phocacart\Administrator\Render\RenderAdminmedia;
use Phoca\Component\Phocacart\Administrator\Render\RenderAdminview;
use Phoca\Component\Phocacart\Administrator\Render\RenderStyle;
use Phoca\Component\Phocacart\Administrator\Utils\Utils;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Factory;
// jimport( 'joomla.application.component.view' );
class HtmlView extends BaseHtmlView
{
	protected $t;
	protected $r;
	protected $s;
	protected $page;

	function display($tpl = null) {

		$app				    = Factory::getApplication();
		$this->page		        = $app->getInput()->get('page', 0, 'int');
		$this->t				= Utils::setVars('wizard');
		$this->r				= new RenderAdminview();
		$this->s                = RenderStyle::getStyles();


		$media = new RenderAdminmedia();

		parent::display($tpl);
	}
}
?>
