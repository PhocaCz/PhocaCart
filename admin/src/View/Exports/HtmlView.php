<?php
/* @package Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license   http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license   http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */
namespace Phoca\Component\Phocacart\Administrator\View\Exports;



defined('_JEXEC') or die();
use Phoca\Component\Phocacart\Administrator\Render\RenderAdminmedia;
use Phoca\Component\Phocacart\Administrator\Render\RenderAdminviews;
use Phoca\Component\Phocacart\Administrator\Render\RenderJs;
use Phoca\Component\Phocacart\Administrator\Utils\Utils;
use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Toolbar\Toolbar;
// jimport('joomla.application.component.view');
class HtmlView extends BaseHtmlView
{
    protected $t;
    protected $r;

    function display($tpl = null) {

        $this->t                = Utils::setVars('export');
        $this->r                = new RenderAdminviews();
        $model                  = $this->getModel();
        $this->t['countexport'] = $model->getItemsCountExport(); // count of products ready in export table
        $this->t['count']       = $model->getItemsCountProduct();// count of products


        $paramsC                             = Utils::getComponentParameters();
        $this->t['import_export_pagination'] = $paramsC->get('import_export_pagination', 20);

        $this->t['count_pagination'] = 0;
        if ($this->t['count'] > 0) {
            if ((int)$this->t['import_export_pagination'] > (int)$this->t['count'] ||
                (int)$this->t['import_export_pagination'] == (int)$this->t['count']) {
                $this->t['count_pagination'] = 1;

            } else if ((int)$this->t['count'] > (int)$this->t['import_export_pagination'] &&
                (int)$this->t['import_export_pagination'] > 0) {

                $this->t['count_pagination'] = ceil((int)$this->t['count'] / (int)$this->t['import_export_pagination']);
            }
        }


        $media = new RenderAdminmedia();
        /** @var CMSWebApplicationInterface $app */
$app = Factory::getApplication();
		$wa  = $app->getDocument()->getWebAssetManager();
		$wa->registerAndUseStyle('com_phocacart.glyphicons-icons-only', $this->t['bootstrap'] . 'css/bootstrap.glyphicons-icons-only.min.css', array('version' => 'auto'));
        //HTMLHelper::stylesheet($this->t['bootstrap'] . 'css/bootstrap.glyphicons-icons-only.min.css');

        $this->addToolbar();
        parent::display($tpl);
    }

    function addToolbar() {

        // require_once JPATH_COMPONENT . '/helpers/' . $this->t['tasks'] . '.php';
        $state = $this->get('State');
        $class = ucfirst($this->t['tasks']) . 'Helper';
        $canDo = ('\Phoca\Component\Phocacart\Administrator\Helper\\' . $class)::getActions($this->t, $state->get('filter.export'));

        ToolbarHelper::title(Text::_($this->t['l'] . '_EXPORT'), 'sign-out');


        // This button is unnecessary but it is displayed because Joomla! design bug
        $bar   = Toolbar::getInstance('toolbar');
        $dhtml = '<a href="index.php?option=com_phocacart" class="btn btn-primary btn-small"><i class="icon-home-2" title="' . Text::_('COM_PHOCACART_CONTROL_PANEL') . '"></i> ' . Text::_('COM_PHOCACART_CONTROL_PANEL') . '</a>';
        $bar->appendButton('Custom', $dhtml);


        if ($canDo->get('core.edit')) {

        }

        ToolbarHelper::divider();
        ToolbarHelper::help('screen.' . $this->t['c'], true);
    }

    protected function getSortFields() {
        return array();
    }
}

?>
