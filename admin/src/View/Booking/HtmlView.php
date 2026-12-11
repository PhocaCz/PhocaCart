<?php
/**
 * @package    phocacart
 * @subpackage Views
 * @copyright  Copyright (C) Jan Pavelka www.phoca.cz
 * @license    http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */

namespace Phoca\Component\Phocacart\Administrator\View\Booking;



defined('_JEXEC') or die;

use Phoca\Component\Phocacart\Administrator\Booking\Booking;
use Phoca\Component\Phocacart\Administrator\Render\RenderAdminmedia;
use Phoca\Component\Phocacart\Administrator\Render\RenderAdminview;
use Phoca\Component\Phocacart\Administrator\Utils\Utils;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\Toolbar;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Factory;

class HtmlView extends BaseHtmlView
{
    protected $form;
    protected $item;
    protected $state;
    protected $t;
    protected $r;
    protected $p;
    protected $history;
    protected $orderInfo;

    public function display($tpl = null)
    {
        $this->t = Utils::setVars('booking');
        $this->r = new RenderAdminview();
        $this->p = Utils::getComponentParameters();

        $this->form  = $this->get('Form');
        $this->item  = $this->get('Item');
        $this->state = $this->get('State');

        $model           = $this->getModel();
        $this->history   = $model->getHistory($this->item->id);
        $this->orderInfo = $model->getOrderInfo($this->item->id);

        if (count($errors = $this->get('Errors'))) {
            throw new \Exception(implode("\n", $errors), 500);
        }

        $media = new RenderAdminmedia();
        $this->addToolbar();


        parent::display($tpl);
    }

    protected function addToolbar()
    {
        Factory::getApplication()->getInput()->set('hidemainmenu', true);

        $isNew = ((int)$this->item->id === 0);

        $text = $isNew ? Text::_( 'COM_PHOCACART_NEW' ) : Text::_('COM_PHOCACART_EDIT');
		ToolbarHelper::title(   Text::_( 'COM_PHOCACART_BOOKING' ).': <small><small>[ ' . $text.' ]</small></small>' , 'calendar');
        //ToolbarHelper::title($isNew ? Text::_('COM_PHOCACART_BOOKING_NEW') : Text::_('COM_PHOCACART_BOOKING_EDIT'), 'calendar-check');

        ToolbarHelper::apply('Booking.apply');
        ToolbarHelper::save('Booking.save');
        ToolbarHelper::save2new('Booking.save2new');
        ToolbarHelper::cancel('Booking.cancel', 'JTOOLBAR_CANCEL');
    }
}
