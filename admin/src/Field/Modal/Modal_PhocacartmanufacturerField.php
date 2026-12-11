<?php
namespace Phoca\Component\Phocacart\Administrator\Field\Modal;


use Phoca\Component\Phocacart\Administrator\Manufacturer\Manufacturer;
/**
 * @package   Phoca Cart
 * @author    Jan Pavelka - https://www.phoca.cz
 * @copyright Copyright (C) Jan Pavelka https://www.phoca.cz
 * @license   http://www.gnu.org/licenses/gpl-2.0.html GNU/GPLv2 and later
 * @cms       Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license   http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 */

defined('JPATH_BASE') or die;
use Joomla\CMS\Form\FormField;
use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Session\Session;

use Joomla\CMS\Language\LanguageHelper;


class Modal_PhocacartmanufacturerField extends FormField
{

	protected $type = 'Modal_Phocacartmanufacturer';
	protected $allowSelect = true;
	protected $allowClear = true;
	protected $allowNew = false;
	protected $allowEdit = false;
	protected $allowPropagate = false;

	public function __get($name)
	{
		switch ($name)
		{
			case 'allowSelect':
			case 'allowClear':
			case 'allowNew':
			case 'allowEdit':
			case 'allowPropagate':
				return $this->$name;
		}

		return parent::__get($name);
	}

	public function __set($name, $value)
	{
		switch ($name)
		{
			case 'allowSelect':
			case 'allowClear':
			case 'allowNew':
			case 'allowEdit':
			case 'allowPropagate':
				$value = (string) $value;
				$this->$name = !($value === 'false' || $value === 'off' || $value === '0');
				break;

			default:
				parent::__set($name, $value);
		}
	}

	public function setup(\SimpleXMLElement $element, $value, $group = null)
	{
		$return = parent::setup($element, $value, $group);

		if ($return)
		{
			$this->allowSelect = ((string) $this->element['select']) !== 'false';
			$this->allowClear = ((string) $this->element['clear']) !== 'false';
			$this->allowPropagate = ((string) $this->element['propagate']) === 'true';

			// Creating/editing menu items is not supported in frontend.
			$isAdministrator = Factory::getApplication()->isClient('administrator');
			$this->allowNew = $isAdministrator ? ((string) $this->element['new']) === 'true' : false;
			$this->allowEdit = $isAdministrator ? ((string) $this->element['edit']) === 'true' : false;
		}

		return $return;
	}


	protected function getInput()
	{

        $clientId    = (int) $this->element['clientid'];
		$languages   = LanguageHelper::getContentLanguages(array(0, 1), false);

		// Load language
		Factory::getLanguage()->load('com_phocacart', JPATH_ADMINISTRATOR);

		// The active article id field.
		$value = (int) $this->value ?: '';

		// Create the modal id.
		$modalId = 'Phocacartmanufacturer_' . $this->id;

		/** @var \Joomla\CMS\WebAsset\WebAssetManager $wa */
		$wa = Factory::getApplication()->getDocument()->getWebAssetManager();

		// Add the modal field script to the document head.
		$wa->useScript('field.modal-fields');

		if ($this->allowSelect)
		{
			Text::script('JGLOBAL_ASSOCIATIONS_PROPAGATE_FAILED');
		}

		// Setup variables for display.
		$linkManufacturers = 'index.php?option=com_phocacart&amp;view=manufacturers&amp;layout=modal&amp;tmpl=component&amp;' . Session::getFormToken() . '=1';
		$linkManufacturer  = 'index.php?option=com_phocacart&amp;view=manufacturer&amp;layout=modal&amp;tmpl=component&amp;' . Session::getFormToken() . '=1';
		$modalTitle   = Text::_('COM_PHOCACART_CHANGE_MANUFACTURER');

		if (isset($this->element['language']))
		{
			$linkManufacturers .= '&amp;forcedLanguage=' . $this->element['language'];
			$linkManufacturer   .= '&amp;forcedLanguage=' . $this->element['language'];
			$modalTitle     .= ' &#8212; ' . $this->element['label'];
		}

		$urlSelect = $linkManufacturers . '&amp;function=jSelectPhocacartmanufacturer_' . $this->id;
		$urlEdit   = $linkManufacturer . '&amp;task=Manufacturer.edit&amp;id=\' + document.getElementById("' . $this->id . '_id").value + \'';
		$urlNew    = $linkManufacturer . '&amp;task=Manufacturer.add';

		if ($value)
		{
			$db    = Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class);
			$query = $db->getQuery(true)
				->select($db->quoteName('title'))
				->from($db->quoteName('#__phocacart_manufacturers'))
				->where($db->quoteName('id') . ' = ' . (int) $value);
			$db->setQuery($query);

			try
			{
				$title = $db->loadResult();
			}
			catch (\RuntimeException $e)
			{
                Factory::getApplication()->enqueueMessage($e->getMessage(), 'error');
			}
		}

		// Placeholder if option is present or not
		if (empty($title))
		{
			if ($this->element->option && (string) $this->element->option['value'] == '')
			{
				$title_holder = Text::_($this->element->option);
			}
			else
			{
				$title_holder = Text::_('COM_PHOCACART_SELECT_A_MANUFACTURER');
			}
		}

		$title = empty($title) ? $title_holder : htmlspecialchars($title, ENT_QUOTES, 'UTF-8');

		// The current product display field.
		//$html  = '<span class="input-append input-group">';
		//$html .= '<input class="input-medium" id="' . $this->id . '_name" type="text" value="' . $title . '" disabled="disabled" size="35" />';

		// The current menu item display field.
		$html  = '';

		if ($this->allowSelect || $this->allowNew || $this->allowEdit || $this->allowClear)
		{
			$html .= '<span class="input-group">';
		}

		$html .= '<input class="form-control" id="' . $this->id . '_name" type="text" value="' . $title . '" disabled="disabled" size="35">';

		// Select manufacturer button
		if ($this->allowSelect)
		{
			$html .= '<button'
				. ' class="btn btn-primary' . ($value ? ' hidden' : '') . '"'
				. ' id="' . $this->id . '_select"'
				. ' data-bs-toggle="modal"'
				. ' type="button"'
				. ' data-bs-target="#ModalSelect' . $modalId . '">'
				. '<span class="icon-file" aria-hidden="true"></span> ' . Text::_('JSELECT')
				. '</button>';
		}

		// New manufacturer button
		if ($this->allowNew)
		{
			$html .= '<button'
				. ' class="btn btn-secondary' . ($value ? ' hidden' : '') . '"'
				. ' id="' . $this->id . '_new"'
				. ' data-bs-toggle="modal"'
				. ' type="button"'
				. ' data-bs-target="#ModalNew' . $modalId . '" >'
				. '<span class="icon-plus" aria-hidden="true"></span> ' . Text::_('JACTION_CREATE')
				. '</button>';
		}

		// Edit manufacturer button
		if ($this->allowEdit)
		{
			$html .= '<button'
				. ' class="btn btn-primary' . ($value ? '' : ' hidden') . '"'
				. ' id="' . $this->id . '_edit"'
				. ' data-bs-toggle="modal"'
				. ' type="button"'
				. ' data-bs-target="#ModalEdit' . $modalId . '">'
				. '<span class="icon-pen-square" aria-hidden="true"></span> ' . Text::_('JACTION_EDIT')
				. '</button>';
		}

		// Clear manufacturer button
		if ($this->allowClear)
		{
			$html .= '<button'
				. ' class="btn btn-secondary ph-js-modal-parent-clear' . ($value ? '' : ' hidden') . '"'
				. ' id="' . $this->id . '_clear"'
				. ' type="button"'
				. ' data-modal-field-prefix="' . htmlspecialchars($this->id, ENT_QUOTES, 'UTF-8') . '">'
				. '<span class="icon-times" aria-hidden="true"></span> ' . Text::_('JCLEAR')
				. '</button>';
		}

		// Propagate manufacturer button
		if ($this->allowPropagate && count($languages) > 2)
		{
			// Strip off language tag at the end
			$tagLength = (int) strlen($this->element['language']);
			$callbackFunctionStem = substr("jSelectPhocacartmanufacturer_" . $this->id, 0, -$tagLength);

			$html .= '<button'
			. ' class="btn btn-primary ph-js-modal-association-propagate' . ($value ? '' : ' hidden') . '"'
			. ' type="button"'
			. ' id="' . $this->id . '_propagate"'
			. ' title="' . Text::_('JGLOBAL_ASSOCIATIONS_PROPAGATE_TIP') . '"'
			. ' data-modal-field-prefix="' . htmlspecialchars($this->id, ENT_QUOTES, 'UTF-8') . '"'
			. ' data-modal-callback-stem="' . htmlspecialchars($callbackFunctionStem, ENT_QUOTES, 'UTF-8') . '">'
			. '<span class="icon-sync" aria-hidden="true"></span> ' . Text::_('JGLOBAL_ASSOCIATIONS_PROPAGATE_BUTTON')
			. '</button>';
		}

		if ($this->allowSelect || $this->allowNew || $this->allowEdit || $this->allowClear)
		{
			$html .= '</span>';
		}

		// Select manufacturer modal
		if ($this->allowSelect)
		{
			$html .= HTMLHelper::_(
				'bootstrap.renderModal',
				'ModalSelect' . $modalId,
				array(
					'title'       => $modalTitle,
					'url'         => $urlSelect,
					'height'      => '400px',
					'width'       => '800px',
					'bodyHeight'  => 70,
					'modalWidth'  => 80,
					'footer'      => '<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">'
										. Text::_('JLIB_HTML_BEHAVIOR_CLOSE') . '</button>',
				)
			);
		}

		// New manufacturer modal
		if ($this->allowNew)
		{
			$html .= HTMLHelper::_(
				'bootstrap.renderModal',
				'ModalNew' . $modalId,
				array(
					'title'       => Text::_('COM_PHOCACART_NEW_MANUFACTURER'),
					'backdrop'    => 'static',
					'keyboard'    => false,
					'closeButton' => false,
					'url'         => $urlNew,
					'height'      => '400px',
					'width'       => '800px',
					'bodyHeight'  => 70,
					'modalWidth'  => 80,
					'footer'      => '<button type="button" class="btn btn-secondary ph-js-modal-edit-action"'
							. ' data-modal-field-prefix="' . htmlspecialchars($this->id, ENT_QUOTES, 'UTF-8') . '" data-modal-action="add" data-modal-item-type="Manufacturer" data-modal-task="cancel" data-modal-form-id="adminForm">'
							. Text::_('JLIB_HTML_BEHAVIOR_CLOSE') . '</button>'
							. '<button type="button" class="btn btn-primary ph-js-modal-edit-action" data-modal-field-prefix="' . htmlspecialchars($this->id, ENT_QUOTES, 'UTF-8') . '" data-modal-action="add" data-modal-item-type="Manufacturer" data-modal-task="save" data-modal-form-id="adminForm">'
							. Text::_('JSAVE') . '</button>'
							. '<button type="button" class="btn btn-success ph-js-modal-edit-action" data-modal-field-prefix="' . htmlspecialchars($this->id, ENT_QUOTES, 'UTF-8') . '" data-modal-action="add" data-modal-item-type="Manufacturer" data-modal-task="apply" data-modal-form-id="adminForm">'
							. Text::_('JAPPLY') . '</button>',
				)
			);
		}

		// Edit Manufacturer modal.
		if ($this->allowEdit)
		{
			$html .= HTMLHelper::_(
				'bootstrap.renderModal',
				'ModalEdit' . $modalId,
				array(
					'title'       => Text::_('COM_PHOCACART_EDIT_MANUFACTURER'),
					'backdrop'    => 'static',
					'keyboard'    => false,
					'closeButton' => false,
					'url'         => $urlEdit,
					'height'      => '400px',
					'width'       => '800px',
					'bodyHeight'  => 70,
					'modalWidth'  => 80,
					'footer'      => '<button type="button" class="btn btn-secondary ph-js-modal-edit-action"'
							. ' data-modal-field-prefix="' . htmlspecialchars($this->id, ENT_QUOTES, 'UTF-8') . '" data-modal-action="edit" data-modal-item-type="Manufacturer" data-modal-task="cancel" data-modal-form-id="adminForm">'
							. Text::_('JLIB_HTML_BEHAVIOR_CLOSE') . '</button>'
							. '<button type="button" class="btn btn-primary ph-js-modal-edit-action" data-modal-field-prefix="' . htmlspecialchars($this->id, ENT_QUOTES, 'UTF-8') . '" data-modal-action="edit" data-modal-item-type="Manufacturer" data-modal-task="save" data-modal-form-id="adminForm">'
							. Text::_('JSAVE') . '</button>'
							. '<button type="button" class="btn btn-success ph-js-modal-edit-action" data-modal-field-prefix="' . htmlspecialchars($this->id, ENT_QUOTES, 'UTF-8') . '" data-modal-action="edit" data-modal-item-type="Manufacturer" data-modal-task="apply" data-modal-form-id="adminForm">'
							. Text::_('JAPPLY') . '</button>',
				)
			);
		}

		// Note: class='required' for client side validation.
		$class = $this->required ? ' class="required modal-value"' : '';

		// Placeholder if option is present or not when clearing field
		if ($this->element->option && (string) $this->element->option['value'] == '')
		{
			$title_holder = Text::_($this->element->option);
		}
		else
		{
			$title_holder = Text::_('COM_PHOCACART_SELECT_A_MANUFACTURER');
		}

		$modalSelectAttributes = '';
		if ($this->allowSelect) {
			$modalSelectAttributes = ' data-modal-select-context="Manufacturer"'
				. ' data-modal-select-field="' . htmlspecialchars($this->id, ENT_QUOTES, 'UTF-8') . '"'
				. ' data-modal-select-callback="jSelectPhocacartmanufacturer_' . htmlspecialchars($this->id, ENT_QUOTES, 'UTF-8') . '"';
		}

		$html .= '<input type="hidden" id="' . $this->id . '_id"' . $class . ' data-required="' . (int) $this->required . '" name="' . $this->name
			. '" data-text="' . htmlspecialchars($title_holder, ENT_COMPAT, 'UTF-8') . '" value="' . $value . '"' . $modalSelectAttributes . '>';

		return $html;
	}

	/**
	 * Method to get the field label markup.
	 *
	 * @return  string  The field label markup.
	 *
	 * @since   3.4
	 */
	protected function getLabel()
	{
		return str_replace($this->id, $this->id . '_name', parent::getLabel());
	}
}
