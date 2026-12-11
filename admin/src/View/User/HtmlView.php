<?php
/* @package Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */
namespace Phoca\Component\Phocacart\Administrator\View\User;



defined('_JEXEC') or die();
use Phoca\Component\Phocacart\Administrator\Render\RenderAdminmedia;
use Phoca\Component\Phocacart\Administrator\Render\RenderAdminview;
use Phoca\Component\Phocacart\Administrator\Utils\Utils;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Factory;
use Joomla\CMS\Toolbar\Toolbar;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Toolbar\ToolbarHelper;
// jimport( 'joomla.application.component.view' );
class HtmlView extends BaseHtmlView
{
	protected $state;
	protected $item;
	protected $form;
	protected $formspecific;
	protected $fields;
	protected $t;
	protected $r;
	protected $u;

	public function display($tpl = null) {

		$app					= Factory::getApplication();
		$this->t				= Utils::setVars('user');
		$this->r				= new RenderAdminview();
		$this->state			= $this->get('State');
		$this->form				= $this->get('Form');
		$this->formspecific		= $this->get('FormSpecific');
		$this->item				= $this->get('Item');
		$this->fields			= $this->get('Fields');


		if (isset($this->item->user_id) && (int)$this->item->user_id > 0) {
			$user_id		= $this->item->user_id;
		} else {
			$user_id		= $this->state->get($this->getName() . '.id');
		}

		$this->u			= Factory::getUser($user_id);

		// There are two forms
		// 1) billing and shipping created by code
		// 2) other info created by XML (user_id, group)
		//$this->form->setValue('user_id', $user_id); // Add user_id to 2) so the field can get right Parameters



		$media = new RenderAdminmedia();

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
		$canDo		= ('\Phoca\Component\Phocacart\Administrator\Helper\\' . $class)::getActions($this->t, $this->state->get('filter.user_id'));

		$text = $isNew ? Text::_( $this->t['l'] . '_NEW' ) : Text::_($this->t['l'] . '_EDIT');
		ToolbarHelper::title(   Text::_( $this->t['l'] . '_CUSTOMER' ).': <small><small>[ ' . $text.' ]</small></small>' , 'users');

		// If not checked out, can save the item.
		if (!$checkedOut && $canDo->get('core.edit')){
			ToolbarHelper::apply($this->t['task'].'.apply', 'JTOOLBAR_APPLY');
			ToolbarHelper::save($this->t['task'].'.save', 'JTOOLBAR_SAVE');
			//JToolbarHelper::addNew($this->t['task'].'.save2new', 'JTOOLBAR_SAVE_AND_NEW');
		}

		if (empty($this->item->id))  {
			ToolbarHelper::cancel($this->t['task'].'.cancel', 'JTOOLBAR_CANCEL');
		}
		else {
			ToolbarHelper::cancel($this->t['task'].'.cancel', 'JTOOLBAR_CLOSE');
		}
		ToolbarHelper::divider();
		ToolbarHelper::help( 'screen.'.$this->t['c'], true );
	}
}
?>
