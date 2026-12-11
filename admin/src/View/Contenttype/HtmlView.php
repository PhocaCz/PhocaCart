<?php
/* @package Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */
namespace Phoca\Component\Phocacart\Administrator\View\Contenttype;



defined('_JEXEC') or die();

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\Toolbar;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Phoca\Component\Phocacart\Administrator\Helper\CommonHelper;
use Phoca\Component\Phocacart\Administrator\Render\RenderAdminmedia;
use Phoca\Component\Phocacart\Administrator\Render\RenderAdminview;
use Phoca\Component\Phocacart\Administrator\Utils\Utils;

class HtmlView extends BaseHtmlView
{
	protected $state;
	protected $item;
	protected $form;
	protected $t;
	protected $r;
	protected $attributeoption;

	public function display($tpl = null)
    {
		$this->t		= Utils::setVars('contenttype');
		$this->r		= new RenderAdminview();
		$this->state	= $this->get('State');
		$this->form		= $this->get('Form');
		$this->item		= $this->get('Item');

		new RenderAdminmedia();

		$this->addToolbar();
		parent::display($tpl);
	}

	protected function addToolbar() {
        // require_once JPATH_COMPONENT.'/helpers/phocacartcommon.php';

		$user		= Factory::getApplication()->getIdentity();
		$isNew		= !$this->item->id;
		$checkedOut	= !($this->item->checked_out == 0 || $this->item->checked_out == $user->id);
		$canDo		= CommonHelper::getActions($this->t, $this->item->id);

		$text = $isNew ? Text::_('COM_PHOCACART_NEW' ) : Text::_('COM_PHOCACART_EDIT');
		ToolbarHelper::title(   Text::_('COM_PHOCACART_CONTENT_TYPE' ).': <small><small>[ ' . $text.' ]</small></small>' , 'sourcetree');

		// If not checked out, can save the item.
		if (!$checkedOut && $canDo->get('core.edit')){
			ToolbarHelper::apply('contenttype.apply');
			ToolbarHelper::save('contenttype.save');
			ToolbarHelper::addNew('contenttype.save2new', 'JTOOLBAR_SAVE_AND_NEW');
		}

		if (empty($this->item->id))  {
			ToolbarHelper::cancel('contenttype.cancel');
		} else {
			ToolbarHelper::cancel('contenttype.cancel', 'JTOOLBAR_CLOSE');
		}

		ToolbarHelper::divider();
		ToolbarHelper::inlinehelp();
		ToolbarHelper::help( 'screen.'.$this->t['c'], true );
	}
}

