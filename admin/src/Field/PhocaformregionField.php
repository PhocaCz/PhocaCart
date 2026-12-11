<?php
/* @package Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */
namespace Phoca\Component\Phocacart\Administrator\Field;

defined('_JEXEC') or die();

use Joomla\CMS\Form\Field\ListField;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\HTML\HTMLHelper;

class PhocaformregionField extends ListField
{
	protected $type = 'Phocaformregion';

	protected function getInput() {

		$db = Factory::getContainer()->get('DatabaseDriver');


		$country = $this->form->getValue('country');
		$countryPhs = $this->form->getValue('country_phs');
		$countryPhb = $this->form->getValue('country_phb');
		$countryId = 0;
		if ($this->id == 'jform_region' && (int)$country > 0) {
			$countryId = (int)$country;
		}

		if ($this->id == 'jform_region_phs' && (int)$countryPhs > 0) {
			$countryId = (int)$countryPhs;
		}
		if ($this->id == 'jform_region_phb' && (int)$countryPhb > 0) {
			$countryId = (int)$countryPhb;
		}

		// If we load the form in checkout, and there is only set default value for country but still not selected by user
		// Test to filter by default value
		if ((int)$countryId == 0) {
			if ($this->id == 'jform_region' && isset($this->form->getField('country')->value) &&  (int)$this->form->getField('country')->value > 0) {
				$countryId = (int)$this->form->getField('country')->value;
			}
			if ($this->id == 'jform_region_phs' && isset($this->form->getField('country_phs')->value) &&  (int)$this->form->getField('country_phs')->value > 0) {
				$countryId = (int)$this->form->getField('country_phs')->value;
			}
			if ($this->id == 'jform_region_phb' && isset($this->form->getField('country_phb')->value) &&  (int)$this->form->getField('country_phb')->value > 0) {
				$countryId = (int)$this->form->getField('country_phb')->value;
			}
		}



		$query = $db->getQuery(true)
			->select([$db->quoteName('a.title', 'text'), $db->quoteName('a.id', 'value')])
			->from($db->quoteName('#__phocacart_regions', 'a'))
			->where($db->quoteName('a.published') . ' = 1');
		if ($countryId > 0) {
			$query->where($db->quoteName('a.country_id') . ' = ' . (int) $countryId);
		}
		$query->order($db->quoteName('a.ordering'));
		$db->setQuery($query);
		$data = $db->loadObjectList();


		// Set default value in case, there is no value
		// Check if the default value belongs to country
		if (($this->value == 0 || $this->value == '') && isset($this->default) && (int)$this->default > 0) {
			$queryR = $db->getQuery(true)
				->select($db->quoteName('a.id'))
				->from($db->quoteName('#__phocacart_regions', 'a'))
				->where($db->quoteName('a.published') . ' = 1');
			if ($countryId > 0) {
				$queryR->where($db->quoteName('a.country_id') . ' = ' . (int) $countryId);
			}
			$queryR->order($db->quoteName('a.ordering'));
			$db->setQuery($queryR);
			$dataR = $db->loadColumn();

			if (!empty($dataR)) {

				if (in_array($this->default, $dataR)) {
					$this->value = $this->default;
				}
			}
		}


		$attr = '';
		$attr .= !empty($this->class) ? ' class="' . $this->class . ' form-select chosen-select ph-input-select-region"' : 'class="form-select chosen-select ph-input-select-region"';
		$attr .= !empty($this->size) ? ' size="' . $this->size . '"' : '';
		$attr .= $this->multiple ? ' multiple' : '';
		$attr .= $this->required ? ' required aria-required="true"' : '';
		$attr .= $this->autofocus ? ' autofocus' : '';

		if ((string) $this->readonly == '1' || (string) $this->readonly == 'true' || (string) $this->disabled == '1'|| (string) $this->disabled == 'true') {
			$attr .= ' disabled="disabled"';
		}
		$attr .= $this->onchange ? ' onchange="' . $this->onchange . '"' : '';


		array_unshift($data, HTMLHelper::_('select.option', '', '-&nbsp;'.Text::_('COM_PHOCACART_SELECT_REGION').'&nbsp;-', 'value', 'text'));

		return HTMLHelper::_('select.genericlist',  $data,  $this->name, trim($attr), 'value', 'text', $this->value, $this->id );
	}
}
?>
