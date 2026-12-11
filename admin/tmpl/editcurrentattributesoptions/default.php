<?php
/*
 * @package Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 * @component Phoca Cart
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */
defined('_JEXEC') or die();
use Phoca\Component\Phocacart\Administrator\Text\Text as PhocaText;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Phoca\Component\Phocacart\Administrator\I18n\I18nHelper;


if ($this->p['typeview'] == 'option') {
	$parentTitle = '';
	if ($this->p['parentattributetitle'] != '') {
		$parentTitle =  ' ('.$this->p['parentattributetitle'].')';
	}

	echo '<h4>'.Text::_('COM_PHOCACART_ACTIVE_OPTIONS_IN_SYSTEM_FOR_CURRENT_ATTRIBUTE') . $parentTitle .'</h4>';

	if (!empty($this->items)) {

		$titleField = str_replace('_current_options', '_title', $this->p['field']);
		$aliasField = str_replace('_current_options', '_alias', $this->p['field']);
		$imageField = str_replace('_current_options', '_image', $this->p['field']);
		$imageSmallField = str_replace('_current_options', '_image_small', $this->p['field']);
		$imageMediumField = str_replace('_current_options', '_image_medium', $this->p['field']);
		$colorField = str_replace('_current_options', '_color', $this->p['field']);

		echo '<div class="ph-attributes-options-box">';

		foreach ($this->items as $k => $v) {
			$fieldValues = [];
			if (I18nHelper::isI18n()) {
				foreach (I18nHelper::getI18nLanguages() as $language) {
					$fieldValues[PhocaText::filterValue($titleField, 'alphanumeric2') . '-' . $language->lang_code] = $v['title_' . $language->lang_id];
					$fieldValues[PhocaText::filterValue($aliasField, 'alphanumeric2') . '-' . $language->lang_code] = $v['alias_' . $language->lang_id];
				}
			} else {
				$fieldValues[PhocaText::filterValue($titleField, 'alphanumeric2')] = $v['title'];
				$fieldValues[PhocaText::filterValue($aliasField, 'alphanumeric2')] = $v['alias'];
			}
			$fieldValues[PhocaText::filterValue($imageField, 'alphanumeric2')] = $v['image'];
			$fieldValues[PhocaText::filterValue($imageSmallField, 'alphanumeric2')] = $v['image_small'];
			$fieldValues[PhocaText::filterValue($imageMediumField, 'alphanumeric2')] = $v['image_medium'];
			$fieldValues[PhocaText::filterValue($colorField, 'alphanumeric2')] = $v['color'];
			$fieldsJson = htmlspecialchars(json_encode($fieldValues, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE), ENT_QUOTES, 'UTF-8');

			echo '<a href="#" class="ph-js-current-attr-select" data-fields="' . $fieldsJson . '"><span class="badge bg-primary">'.$v['title'].'</span></a>';
		}
		echo '</div>';
	} else {
		echo '<div>'.Text::_('COM_PHOCACART_NO_ACTIVE_OPTIONS_FOUND_FOR_ATTRIBUTE'). '' . $parentTitle .'</div>';
	}



} else {
	echo '<h4>'.Text::_('COM_PHOCACART_ACTIVE_ATTRIBUTES_IN_SYSTEM').'</h4>';

	if (!empty($this->items)) {

		$titleField = str_replace('_current_attributes', '_title', $this->p['field']);
		$aliasField = str_replace('_current_attributes', '_alias', $this->p['field']);

		echo '<div class="ph-attributes-options-box">';

		foreach ($this->items as $k => $v) {
			$fieldValues = [];
			if (I18nHelper::isI18n()) {
				foreach (I18nHelper::getI18nLanguages() as $language) {
					$fieldValues[PhocaText::filterValue($titleField, 'alphanumeric2') . '-' . $language->lang_code] = $v['title_' . $language->lang_id];
					$fieldValues[PhocaText::filterValue($aliasField, 'alphanumeric2') . '-' . $language->lang_code] = $v['alias_' . $language->lang_id];
				}
			} else {
				$fieldValues[PhocaText::filterValue($titleField, 'alphanumeric2')] = $v['title'];
				$fieldValues[PhocaText::filterValue($aliasField, 'alphanumeric2')] = $v['alias'];
			}

			$fieldsJson = htmlspecialchars(json_encode($fieldValues, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE), ENT_QUOTES, 'UTF-8');
			echo '<a href="#" class="ph-js-current-attr-select" data-fields="' . $fieldsJson . '"><span class="badge bg-primary">'.$v['title'].'</span></a>';
		}
		echo '</div>';
	} else {
		echo '<div>' . Text::_('COM_PHOCACART_NO_ACTIVE_ATTRIBUTES_FOUND') . '</div>';
	}


}

?>
