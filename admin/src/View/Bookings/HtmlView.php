<?php
/**
 * @package    phocacart
 * @subpackage Views
 * @copyright  Copyright (C) Jan Pavelka www.phoca.cz
 * @license    http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */

namespace Phoca\Component\Phocacart\Administrator\View\Bookings;



defined('_JEXEC') or die;

use Phoca\Component\Phocacart\Administrator\Booking\Booking;
use Phoca\Component\Phocacart\Administrator\Helper\BookingsHelper;
use Phoca\Component\Phocacart\Administrator\Render\RenderAdminmedia;
use Phoca\Component\Phocacart\Administrator\Render\RenderAdminview;
use Phoca\Component\Phocacart\Administrator\Render\RenderAdminviews;
use Phoca\Component\Phocacart\Administrator\Utils\Utils;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\Toolbar;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Joomla\CMS\Language\Text;
// jimport('joomla.application.component.view');
class HtmlView extends BaseHtmlView
{
    protected $items;
    protected $pagination;
    protected $state;
    protected $t;
    protected $r;
    public $filterForm;
    public $activeFilters;

    public function display($tpl = null)
    {
        $this->t = Utils::setVars('booking');
        $this->r = new RenderAdminviews();

        $this->items            = $this->get('Items');
        $this->calendarBookings = $this->get('CalendarBookings');
        $this->pagination       = $this->get('Pagination');
        $this->state         = $this->get('State');
        $this->filterForm    = $this->get('FilterForm');
        $this->activeFilters = $this->get('ActiveFilters');

        if (!empty($errors = $this->get('Errors'))) {
            throw new \Exception(implode("\n", $errors), 500);
        }

        $media = new RenderAdminmedia();
        $this->addToolbar();

        parent::display($tpl);
    }

    protected function addToolbar()
    {
       // require_once JPATH_COMPONENT . '/helpers/phocacartbookings.php';
        $canDo = BookingsHelper::getActions($this->t, $this->state->get('filter.id'));
        $bar   = Toolbar::getInstance('toolbar');

        ToolbarHelper::title(Text::_('COM_PHOCACART_BOOKINGS'), 'calendar');

        if ($canDo->get('core.create')) {
            ToolbarHelper::addNew('Booking.add');
        }

        if ($canDo->get('core.edit')) {
            ToolbarHelper::editList('Booking.edit');
        }

        if ($canDo->get('core.delete')) {
            $title = Text::_('JTOOLBAR_DELETE');
            ToolbarHelper::deleteList(Text::_('COM_PHOCACART_WARNING_DELETE_ITEMS'), 'phocacartbookings.delete', $title);
        }

        ToolbarHelper::preferences('com_phocacart');

        RenderAdminview::renderWizardButton('back');
    }
}
