<?php
/* @package Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license   http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license   http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */
namespace Phoca\Component\Phocacart\Administrator\View\Formfields;



defined('_JEXEC') or die();
use Phoca\Component\Phocacart\Administrator\Render\RenderAdminmedia;
use Phoca\Component\Phocacart\Administrator\Render\RenderAdminviews;
use Phoca\Component\Phocacart\Administrator\Utils\Utils;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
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

    function display($tpl = null) {

        $this->t             = Utils::setVars('formfield');
        $this->r             = new RenderAdminviews();
        $this->items         = $this->get('Items');
        $this->pagination    = $this->get('Pagination');
        $this->state         = $this->get('State');
        $this->filterForm    = $this->get('FilterForm');
        $this->activeFilters = $this->get('ActiveFilters');

        // Check for errors.
        if (count($errors = $this->get('Errors'))) {
            throw new \Exception(implode("\n", $errors), 500);
            return false;
        }

        // Preprocess the list of items to find ordering divisions.
        foreach ($this->items as &$item) {
            $this->ordering[0][] = $item->id;
        }

        $media = new RenderAdminmedia();

        $this->addToolbar();
        parent::display($tpl);
    }

    function addToolbar() {

        // require_once JPATH_COMPONENT . '/helpers/' . $this->t['tasks'] . '.php';
        $state = $this->get('State');
        $class = ucfirst($this->t['tasks']) . 'Helper';
        $canDo = ('\Phoca\Component\Phocacart\Administrator\Helper\\' . $class)::getActions($this->t, $state->get('filter.formfield_id'));

        ToolbarHelper::title(Text::_($this->t['l'] . '_FORM_FIELDS'), 'fields');

        if ($canDo->get('core.create')) {
            ToolbarHelper::addNew($this->t['task'] . '.add', 'JTOOLBAR_NEW');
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
            ToolbarHelper::deleteList($this->t['l'] . '_WARNING_DELETE_ITEMS_MAY_MEAN_DELETING_USER_DATA', 'phocacartformfields.delete', $this->t['l'] . '_DELETE');
        }


        ToolbarHelper::divider();
        ToolbarHelper::help('screen.' . $this->t['c'], true);
    }

    protected function getSortFields() {
        return array(
            'a.ordering' => Text::_('JGRID_HEADING_ORDERING'),
            'a.title' => Text::_($this->t['l'] . '_NAME'),
            'a.label' => Text::_($this->t['l'] . '_LABEL'),
            'a.type' => Text::_($this->t['l'] . '_TYPE'),
            'a.type_default' => Text::_($this->t['l'] . '_DEFAULT'),
            'a.display_billing' => Text::_($this->t['l'] . '_FORM_DISPLAY_BILLING'),
            'a.display_shipping' => Text::_($this->t['l'] . '_FORM_DISPLAY_SHIPPING'),
            'a.display_account' => Text::_($this->t['l'] . '_FORM_DISPLAY_ACCOUNT'),
            'a.published' => Text::_($this->t['l'] . '_PUBLISHED'),
            'a.required' => Text::_($this->t['l'] . '_REQUIRED'),
            'a.id' => Text::_('JGRID_HEADING_ID')
        );
    }
}

?>
