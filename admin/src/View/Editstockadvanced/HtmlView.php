<?php
/* @package Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */
namespace Phoca\Component\Phocacart\Administrator\View\Editstockadvanced;



defined( '_JEXEC' ) or die();
use Phoca\Component\Phocacart\Administrator\Attribute\Attribute;
use Phoca\Component\Phocacart\Administrator\Product\Product;
use Phoca\Component\Phocacart\Administrator\Render\RenderAdminmedia;
use Phoca\Component\Phocacart\Administrator\Render\RenderAdminview;
use Phoca\Component\Phocacart\Administrator\Utils\Utils;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
// jimport( 'joomla.application.component.view' );
/*
phocacart import('phocacart.cart.cart');
phocacart import('phocacart.cart.cartdb');
phocacart import('phocacart.cart.rendercart');
phocacart import('phocacart.currency.currency');
*/

class HtmlView extends BaseHtmlView
{
	protected $t;
	protected $r;
	protected $item;
	protected $itemhistory;
	protected $id;
	function display($tpl = null) {

		$app					= Factory::getApplication();
		$this->id				= $app->getInput()->get('id', 0, 'int');

		if ($this->id < 1) {
			echo '<div class="alert alert-error">';
		    echo Text::_('COM_PHOCACART_NO_PRODUCT_FOUND'). '<br/>';
			echo Text::_('COM_PHOCACART_CLOSE_WINDOW_SAVE_THE_PRODUCT_FIRST');
		    echo '</div>';
			return;
		}

		$component = $app->bootComponent('com_phocacart');
		$model = $component->getMVCFactory()->createModel('Editstockadvanced', 'Administrator');
		$this->state	= $model->getState();
		$this->state->set('phocacarteditstockadvanced.id', (int)$this->id);
		$this->form		= $model->getForm();
		$this->item		= $model->getItem();

		$media = new RenderAdminmedia();


		$this->t						= Utils::setVars('editstockadvanced');
		$this->r						= new RenderAdminview();
		/*$this->t['product']				= Product::getProduct((int)$this->id);
		$this->t['attr_options']		= Attribute::getAttributesAndOptions((int)$this->id);
		$this->t['combinations']		= [];
		$this->t['combinations_data']	= [];

		if (!empty($this->t['product'])) {
			Attribute::getCombinations( $this->t['product']->id, $this->t['product']->title,  $this->t['attr_options'], $this->t['combinations']);
			// Load data from database
			$this->t['combinations_data'] = Attribute::getCombinationsDataByProductId($this->t['product']->id);

		}*/




		parent::display($tpl);
	}
}
?>
