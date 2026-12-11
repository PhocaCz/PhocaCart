<?php
/* @package Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license   http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license   http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */
namespace Phoca\Component\Phocacart\Administrator\View\Orders;



defined('_JEXEC') or die();
use Phoca\Component\Phocacart\Administrator\Render\RenderAdminmedia;
use Phoca\Component\Phocacart\Administrator\Render\RenderAdminviews;
use Phoca\Component\Phocacart\Administrator\Render\RenderStyle;
use Phoca\Component\Phocacart\Administrator\Utils\Utils;
use Phoca\Component\Phocacart\Administrator\Utils\UtilsExtension;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Toolbar\Toolbar;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Joomla\CMS\Language\Text;
// jimport('joomla.application.component.view');
class HtmlView extends BaseHtmlView
{
    protected $items;
    protected $pagination;
    protected $state;
    public $filterForm;
    public $activeFilters;
    protected $t;
    protected $r;
    protected $s;

    function display($tpl = null)
    {

        $document            = Factory::getApplication()->getDocument();
        $this->t             = Utils::setVars('order');
        $this->r             = new RenderAdminviews();
        $this->s             = RenderStyle::getStyles();
        $this->items         = $this->get('Items');
        $this->pagination    = $this->get('Pagination');
        $this->state         = $this->get('State');
        $this->filterForm    = $this->get('FilterForm');
        $this->activeFilters = $this->get('ActiveFilters');
        $media = new RenderAdminmedia();

        $this->t['filter-ps-opened'] = 0;
        if ((int)$this->state->get('filter.shipping_id') > 0 || (int)$this->state->get('filter.payment_id') > 0) {
               $this->t['filter-ps-opened'] = 1;
        }


        // Check for errors.
        if (count($errors = $this->get('Errors'))) {
            throw new \Exception(implode("\n", $errors), 500);
            return false;
        }

        // Preprocess the list of items to find ordering divisions.
        foreach ($this->items as &$item) {
            $this->ordering[0][] = $item->id;
        }

        //$media = new RenderAdminmedia();
       
        $app = Factory::getApplication();
		$wa  = $app->getDocument()->getWebAssetManager();
		$wa->registerAndUseStyle('com_phocacart.glyphicons-icons-only', $this->t['bootstrap'] . 'css/bootstrap.glyphicons-icons-only.min.css', array('version' => 'auto'));
        //HTMLHelper::stylesheet($this->t['bootstrap'] . 'css/bootstrap.glyphicons-icons-only.min.css');

        $this->t['plugin-pdf']    = UtilsExtension::getExtensionInfo('phocacart', 'plugin', 'phocapdf');
        $this->t['component-pdf'] = UtilsExtension::getExtensionInfo('com_phocapdf');


        $this->addToolbar();
        parent::display($tpl);
    }

    protected function addToolbar()
    {

        // require_once JPATH_COMPONENT . '/helpers/' . $this->t['tasks'] . '.php';
        $state = $this->get('State');
        $class = ucfirst($this->t['tasks']) . 'Helper';
        $canDo = ('\Phoca\Component\Phocacart\Administrator\Helper\\' . $class)::getActions($this->t, $state->get('filter.order_id'));

        ToolbarHelper::title(Text::_($this->t['l'] . '_ORDERS'), 'cart');

        if ($canDo->get('core.create')) {
            //JToolbarHelper::addNew($this->t['task'].'.add','JTOOLBAR_NEW');
        }

        if ($canDo->get('core.edit')) {
            ToolbarHelper::editList($this->t['task'] . '.edit', 'JTOOLBAR_EDIT');
        }
        if ($canDo->get('core.edit.state')) {

            ToolbarHelper::divider();
            ToolbarHelper::custom($this->t['tasks'] . '.publish', 'publish.png', 'publish_f2.png', 'JTOOLBAR_PUBLISH', true);
            ToolbarHelper::custom($this->t['tasks'] . '.unpublish', 'unpublish.png', 'unpublish_f2.png', 'JTOOLBAR_UNPUBLISH', true);
        }

        if ($canDo->get('core.delete')) {
            ToolbarHelper::deleteList($this->t['l'] . '_WARNING_DELETE_ITEMS', 'phocacartorders.delete', $this->t['l'] . '_DELETE');
        }



        if ((int)$this->state->get('filter.shipping_id') > 0) {
            $bar 	= Toolbar::getInstance('toolbar');
            $dhtml = '<joomla-toolbar-button><button class="btn btn-primary btn-small" data-toolbar-task="phocacartorders.exportshipping" data-require-selection-msg="' . htmlspecialchars(Text::_('COM_PHOCACART_WARNING_EXPORT_MAKE_SELECTION'), ENT_QUOTES, 'UTF-8') . '" data-confirm-msg="' . htmlspecialchars(Text::_('COM_PHOCACART_INFO_SHIPPING_EXPORT'), ENT_QUOTES, 'UTF-8') . '"><i class="icon-share" title="'.Text::_('COM_PHOCACART_EXPORT_SHIPPING').'"></i> '.Text::_('COM_PHOCACART_EXPORT_SHIPPING').'</button></joomla-toolbar-button>';
		$bar->appendButton('Custom', $dhtml);
        }

        ToolbarHelper::divider();
        ToolbarHelper::help('screen.' . $this->t['c'], true);
    }

    protected function getSortFields()
    {
        return array(
            //'a.ordering'		=> Text::_('JGRID_HEADING_ORDERING'),
            'order_number' => Text::_($this->t['l'] . '_ORDER_NUMBER'),
            'user_username' => Text::_($this->t['l'] . '_USER'),
            'a.status_id' => Text::_($this->t['l'] . '_STATUS'),
            'total_amount' => Text::_($this->t['l'] . '_TOTAL'),
            'a.date' => Text::_($this->t['l'] . '_DATE_ADDED'),
            'a.modified' => Text::_($this->t['l'] . '_DATE_MODIFIED'),
            'a.notify' => Text::_($this->t['l'] . '_USER_NOTIFIED'),
            'a.published' => Text::_($this->t['l'] . '_PUBLISHED'),
            'a.id' => Text::_('JGRID_HEADING_ID')
        );
    }
}
