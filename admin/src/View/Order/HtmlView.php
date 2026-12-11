<?php
/* @package Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */
namespace Phoca\Component\Phocacart\Administrator\View\Order;



defined('_JEXEC') or die();

use Phoca\Component\Phocacart\Administrator\Order\Order;
use Phoca\Component\Phocacart\Administrator\Order\OrderView;
use Phoca\Component\Phocacart\Administrator\Price\Price;
use Phoca\Component\Phocacart\Administrator\Render\RenderAdminmedia;
use Phoca\Component\Phocacart\Administrator\Render\RenderAdminview;
use Phoca\Component\Phocacart\Administrator\Utils\Utils;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Factory;
use Joomla\CMS\Toolbar\Toolbar;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Phoca\Component\Phocacart\Administrator\Dispatcher\EventDispatcher;
use Phoca\Component\Phocacart\Administrator\Event;
// jimport( 'joomla.application.component.view' );
class HtmlView extends BaseHtmlView
{
	protected $state;
	protected $item;
	protected $itemcommon;
	protected $itemproducts;
	protected $itemtotal;
	protected $form;
	protected $fieldsbas;
	protected $formbas;
	protected $t;
	protected $r;
	protected $u;
	protected $pr;
	protected $p;

    protected object $events;

	public function display($tpl = null) {

		$paramsC 					    		= Utils::getComponentParameters();
		$this->p['order_language_variables']	= $paramsC->get( 'order_language_variables', 0 );

		$this->t		= Utils::setVars('order');
		$this->r		= new RenderAdminview();
		$this->state	= $this->get('State');
		$this->form		= $this->get('Form');
		$this->item		= $this->get('Item');
		$model 			= $this->getModel();
		$this->u		= Factory::getUser($this->item->user_id);
		$order			= new OrderView();
		$this->pr		= new Price();
		$this->pr->setCurrency($this->item->currency_id, $this->item->id);


		$this->fieldsbas				= $model->getFieldsBaS();
		$this->formbas					= $model->getFormBaS($this->item->id);
		$this->itemcommon				= $order->getItemCommon($this->item->id);
		$this->itemproducts 			= $order->getItemProducts($this->item->id);
		$this->itemproductdiscounts 	= $order->getItemProductDiscounts($this->item->id);

		$this->itemtotal 				= $order->getItemTotal($this->item->id);
		$this->itemtaxrecapitulation 	= $order->getItemTaxRecapitulation($this->item->id);

		$this->itembas					= $order->getItemBaS($this->item->id, 1);


		new RenderAdminmedia();

        $this->events = (object)[
            'GetUserBillingInfoAdminEdit' => '',
            'GetShippingBranchInfoAdminEdit' => '',
        ];
        if (!empty($this->itemcommon) && isset($this->itemcommon->params_user)) {
            $results = EventDispatcher::dispatch(new Event\Tax\GetUserBillingInfoAdminEdit('com_phocacart.order', $this->itemcommon));

            if (!empty($results)) {
                foreach ($results as $k => $v) {
                    if ($v != false && isset($v['content']) && $v['content'] != '') {
                        $this->events->GetUserBillingInfoAdminEdit .= $v['content'];
                    }
                }
            }
        }

        if (isset($this->itemcommon->shipping_id) && (int)$this->itemcommon->shipping_id > 0 && isset($this->itemcommon->params_shipping)) {
            $paramsShipping = json_decode($this->itemcommon->params_shipping, true);

            if (isset($paramsShipping['method']) && $paramsShipping['method'] != '') {
                $results = EventDispatcher::dispatch(new Event\Shipping\GetShippingBranchInfoAdminEdit('com_phocacart.order', $this->itemcommon, [
                    'pluginname' => $paramsShipping['method'],
                    'item'       => [
                        'id'          => (int) $this->itemcommon->id,
                        'shipping_id' => (int) $this->itemcommon->shipping_id,
                    ]
                ]));

                if (!empty($results)) {
                    foreach ($results as $k => $v) {
                        if ($v != false && isset($v['content']) && $v['content'] != '') {
                            $this->events->GetShippingBranchInfoAdminEdit .= $v['content'];
                        }
                    }
                }
            }
        }

		$this->addToolbar();
		parent::display($tpl);
	}

	protected function addToolbar() {

		// require_once JPATH_COMPONENT.'/helpers/'.$this->t['tasks'].'.php';
		Factory::getApplication()->getInput()->set('hidemainmenu', true);
		$bar 		= Toolbar::getInstance('toolbar');
		$user		= Factory::getApplication()->getIdentity();
		$isNew		= ($this->item->id == 0);
		$checkedOut	= !($this->item->checked_out == 0 || $this->item->checked_out == $user->get('id'));
		$class		= ucfirst($this->t['tasks']).'Helper';
		$canDo		= ('\Phoca\Component\Phocacart\Administrator\Helper\\' . $class)::getActions($this->t, $this->state->get('filter.order_id'));

		$text = $isNew ? Text::_( $this->t['l'] . '_NEW' ) : Text::_($this->t['l'] . '_EDIT');
		ToolbarHelper::title(   Text::_( $this->t['l'] . '_ORDER' ).': <small><small>[ ' . $text.' ]</small></small>' , 'cart');

		// If not checked out, can save the item.
		if (!$checkedOut && $canDo->get('core.edit')){
			ToolbarHelper::apply($this->t['task'].'.apply', 'JTOOLBAR_APPLY');
			ToolbarHelper::save($this->t['task'].'.save', 'JTOOLBAR_SAVE');
		}

		if (empty($this->item->id))  {
			ToolbarHelper::cancel($this->t['task'].'.cancel', 'JTOOLBAR_CANCEL');
		}
		else {
			ToolbarHelper::cancel($this->t['task'].'.cancel', 'JTOOLBAR_CLOSE');
		}
		ToolbarHelper::divider();
		ToolbarHelper::inlinehelp();
		ToolbarHelper::help( 'screen.'.$this->t['c'], true );
	}
}
