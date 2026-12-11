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

use Joomla\CMS\Factory;
use Joomla\CMS\Form\Field\ListField;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Uri\Uri;

class PhocaformcountryField extends ListField
{
	protected $type = 'Phocaformcountry';

	protected function getInput()
	{
		$app = Factory::getApplication();
		$regionId = str_replace('country', 'region', $this->id);
		$app->getDocument()->getWebAssetManager()->registerAndUseScript(
			'com_phocacart.phocaformcountry',
			'media/com_phocacart/js/phoca/phocaformcountry.js',
			['version' => 'auto'],
			['defer' => true]
		);

		if (!$app->isClient('administrator')) {
			$url = Uri::base(true) . '/index.php?option=com_phocacart&task=checkout.setregion&format=json&' . Session::getFormToken() . '=1';
		} else {
			$url = Uri::base(true) . '/index.php?option=com_phocacart&task=phocacartuser.setregion&format=json&' . Session::getFormToken() . '=1';
		}

		$attributes = [];
		$attributes[] = 'class="' . htmlspecialchars(trim($this->class . ' form-select chosen-select ph-input-select-countries'), ENT_COMPAT, 'UTF-8') . '"';
		$attributes[] = 'data-region-id="' . htmlspecialchars($regionId, ENT_COMPAT, 'UTF-8') . '"';
		$attributes[] = 'data-region-url="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '"';
		$attributes[] = !empty($this->size) ? 'size="' . (int) $this->size . '"' : '';
		$attributes[] = $this->multiple ? 'multiple' : '';
		$attributes[] = $this->required ? 'required aria-required="true"' : '';
		$attributes[] = $this->autofocus ? 'autofocus' : '';
		$attributes[] = ($this->readonly || $this->disabled) ? 'disabled' : '';
		$attributes[] = $this->onchange ? 'onchange="' . htmlspecialchars($this->onchange, ENT_COMPAT, 'UTF-8') . '"' : '';

		$options = $this->getOptions();
		array_unshift($options, HTMLHelper::_('select.option', '', '-&nbsp;' . Text::_('COM_PHOCACART_SELECT_COUNTRY') . '&nbsp;-', 'value', 'text'));

		return HTMLHelper::_('select.genericlist', $options, $this->name, implode(' ', array_filter($attributes)), 'value', 'text', $this->value, $this->id);
	}

	protected function getOptions()
	{
		$db = Factory::getContainer()->get('DatabaseDriver');
		$query = $db->getQuery(true)
			->select([$db->quoteName('a.title', 'text'), $db->quoteName('a.id', 'value')])
			->from($db->quoteName('#__phocacart_countries', 'a'))
			->where($db->quoteName('a.published') . ' = 1')
			->order($db->quoteName('a.ordering'));

		$db->setQuery($query);

		return $db->loadObjectList();
	}

	private function json(string $value): string
	{
		return json_encode($value, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
	}
}
