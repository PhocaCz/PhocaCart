<?php
/* @package Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */
namespace Phoca\Component\Phocacart\Administrator\View\Catalogs;



defined( '_JEXEC' ) or die();
use Phoca\Component\Phocacart\Administrator\Product\Product;
use Phoca\Component\Phocacart\Administrator\Render\RenderAdminmedia;
use Phoca\Component\Phocacart\Administrator\Render\RenderStyle;
use Phoca\Component\Phocacart\Administrator\Utils\Utils;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
// jimport( 'joomla.application.component.view' );
class HtmlView extends BaseHtmlView
{

	protected $state;
	protected $t;
	protected $r;
	protected $s;
	protected $params;
	protected $items 	= [];


	function display($tpl = null) {

		$document = Factory::getApplication()->getDocument();
		$document->setTitle(Text::_('COM_PHOCACART_CATALOG'));

		$this->t				= Utils::setVars('catalog');
		$this->s                = RenderStyle::getStyles();
		$this->state			= $this->get('State');
		$this->params			= Utils::getComponentParameters();
		$app				= Factory::getApplication();
		$this->t['format']	= $app->getInput()->get('format', '', 'string');
		$cid				= $app->getInput()->get('cid', '', 'string');


		$cidA = array_map('intval', explode(',', $cid));

		$this->items = Product::getProductsByCategories($cidA);


		$media = new RenderAdminmedia();

		parent::display();
	}
}
?>
