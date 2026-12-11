<?php
/* @package Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license   http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license   http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */
namespace Phoca\Component\Phocacart\Administrator\View\Info;



defined('_JEXEC') or die();
use Phoca\Component\Phocacart\Administrator\Render\RenderAdminmedia;
use Phoca\Component\Phocacart\Administrator\Render\RenderAdminview;
use Phoca\Component\Phocacart\Administrator\Utils\Utils;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Toolbar\Toolbar;
// jimport('joomla.application.component.view');
class HtmlView extends BaseHtmlView
{
    protected $t;
    protected $r;

    public function display($tpl = null) {
        $this->t                    = Utils::setVars();
        $this->r                    = new RenderAdminview();
        $media                      = new RenderAdminmedia();
        $this->t['version']         = Utils::getPhocaVersion('com_phocacart');
        $this->t['component_head']  = $this->t['l'] . '_PHOCA_CART';
        $this->t['component_links'] = $this->r->getLinks(1);
        $this->addToolbar();
        parent::display($tpl);
    }

    protected function addToolbar() {
        // require_once JPATH_COMPONENT . '/helpers/' . $this->t['c'] . 'cp.php';
        $class = $this->t['n'] . 'CpHelper';
        $canDo = ('\Phoca\Component\Phocacart\Administrator\Helper\\' . $class)::getActions($this->t['c']);

        ToolbarHelper::title(Text::_($this->t['l'] . '_PM_INFO'), 'info-circle');

        // This button is unnecessary but it is displayed because Joomla! design bug
        $bar   = Toolbar::getInstance('toolbar');
        $dhtml = '<a href="index.php?option=com_phocacart" class="btn btn-primary btn-small"><i class="icon-home-2" title="' . Text::_('COM_PHOCACART_CONTROL_PANEL') . '"></i> ' . Text::_('COM_PHOCACART_CONTROL_PANEL') . '</a>';
        $bar->appendButton('Custom', $dhtml);

        if ($canDo->get('core.admin')) {
            ToolbarHelper::preferences('com_' . $this->t['c']);
        }
        ToolbarHelper::divider();
        ToolbarHelper::help('screen.' . $this->t['c'], true);
    }
}

?>
