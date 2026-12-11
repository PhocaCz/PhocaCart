<?php
/**
 * @package    phocacart
 * @subpackage Views
 * @copyright  Copyright (C) Jan Pavelka www.phoca.cz
 * @license    http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */

namespace Phoca\Component\Phocacart\Administrator\View\Subscriptions;



defined('_JEXEC') or die;

use Phoca\Component\Phocacart\Administrator\Render\RenderAdminmedia;
use Phoca\Component\Phocacart\Administrator\Render\RenderAdminview;
use Phoca\Component\Phocacart\Administrator\Render\RenderAdminviews;
use Phoca\Component\Phocacart\Administrator\Subscription\Subscription;
use Phoca\Component\Phocacart\Administrator\Utils\Utils;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\Toolbar;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Phoca\Component\Phocacart\Administrator\Helper\SubscriptionsHelper;
// jimport( 'joomla.application.component.view' );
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
        // Init Phoca Cart Helpers
        $this->t = Utils::setVars('subscription');
        $this->r = new RenderAdminviews();

        $this->items         = $this->get('Items');
        $this->pagination    = $this->get('Pagination');
        $this->state         = $this->get('State');
        $this->filterForm    = $this->get('FilterForm');
        $this->activeFilters = $this->get('ActiveFilters');

        // Check for errors.
        if (!empty($errors = $this->get('Errors'))) {
            throw new \Exception(implode("\n", $errors), 500);
        }

        $media = new RenderAdminmedia();

        $this->addToolbar();

        parent::display($tpl);
    }

    protected function addToolbar()
    {
        // require_once JPATH_COMPONENT.'/helpers/phocacartsubscriptions.php';
        $canDo = SubscriptionsHelper::getActions($this->t, $this->state->get('filter.id'));
        $bar   = Toolbar::getInstance('toolbar');

        ToolbarHelper::title(Text::_('COM_PHOCACART_SUBSCRIPTIONS'), 'calendar');

        if ($canDo->get('core.create')) {
            ToolbarHelper::addNew('Subscription.add');
        }

        if ($canDo->get('core.edit')) {
            ToolbarHelper::editList('Subscription.edit');
        }

        if ($canDo->get('core.edit.state')) {
         /*   $dropdown = $bar->dropdownButton('status-group')->text('JTOOLBAR_CHANGE_STATUS')->toggleSplit(false)->icon('icon-ellipsis-h')->buttonClass('btn btn-action');
            $childBar = $dropdown->getChildToolbar();
            $childBar->publish('phocacartsubscriptions.publish')->listCheck(true);
            $childBar->unpublish('phocacartsubscriptions.unpublish')->listCheck(true);*/
        }

        if ($canDo->get('core.delete')) {
            $title = Text::_('JTOOLBAR_DELETE');
            ToolbarHelper::deleteList('COM_PHOCACART_SUBSCRIPTION_DELETE_CONFIRM_WITH_LOGS', 'phocacartsubscriptions.delete', $title);
        }

        ToolbarHelper::preferences('com_phocacart');

        RenderAdminview::renderWizardButton('back');
    }
}
