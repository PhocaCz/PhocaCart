<?php
/* @package Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */
namespace Phoca\Component\Phocacart\Administrator\View\Editproductpricehistory;



defined( '_JEXEC' ) or die();
use Phoca\Component\Phocacart\Administrator\Price\PriceHistory;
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

		$this->t		= Utils::setVars('pricehistory');
		$this->r		= new RenderAdminview();
		$this->state	= $this->get('State');
		$this->state->set('phocacarteditproductpricehistory.id', (int)$this->id);
		$this->form		= $this->get('Form');
		$this->item		= $this->get('Item');




		$this->t						= Utils::setVars('product');
		$this->r						= new RenderAdminview();
		$this->t['history']				= PriceHistory::getPriceHistoryById((int)$this->id, 0, 1);





		$media = new RenderAdminmedia();

		parent::display($tpl);
	}
}
?>
