<?php
/**
 * @package    phocacart
 * @subpackage Views
 * @copyright  Copyright (C) Jan Pavelka www.phoca.cz
 * @license    http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */

namespace Phoca\Component\Phocacart\Administrator\View\Subscription;



defined('_JEXEC') or die;

use Phoca\Component\Phocacart\Administrator\Render\RenderAdminmedia;
use Phoca\Component\Phocacart\Administrator\Render\RenderAdminview;
use Phoca\Component\Phocacart\Administrator\Render\RenderStyle;
use Phoca\Component\Phocacart\Administrator\Subscription\Subscription;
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
	protected $s;

    public function display($tpl = null)
    {

        $this->t		= Utils::setVars('subscription');
		$this->r		= new RenderAdminview();
        $this->p 		= Utils::getComponentParameters();
		$this->s        = RenderStyle::getStyles();

        $this->form          = $this->get('Form');
        $this->item          = $this->get('Item');
        $this->state         = $this->get('State');

        $model = $this->getModel();
        $this->history       = $model->getHistory($this->item->id);
        $this->acl           = $model->getACL($this->item->id);
        $this->allStatuses   = Subscription::getStatuses();
        $this->orderInfo     = $model->getOrderInfo($this->item->id);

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

        $isNew = ($this->item->id == 0);

        ToolbarHelper::title($isNew ? Text::_('COM_PHOCACART_SUBSCRIPTION_NEW') : Text::_('COM_PHOCACART_SUBSCRIPTION_EDIT'), 'card-checklist');

        ToolbarHelper::apply('Subscription.apply');
        ToolbarHelper::save('Subscription.save');
        ToolbarHelper::save2new('Subscription.save2new');
        ToolbarHelper::cancel('Subscription.cancel', 'JTOOLBAR_CANCEL');
    }
}
