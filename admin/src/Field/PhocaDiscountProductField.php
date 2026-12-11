<?php
namespace Phoca\Component\Phocacart\Administrator\Field;


use Phoca\Component\Phocacart\Administrator\Discount\DiscountCart;
/* @package Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */
defined('JPATH_BASE') or die();
use Joomla\CMS\Form\FormField;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Factory;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Language\Text;
// jimport('joomla.form.formfield');
class PhocaDiscountProductField extends FormField
{
	public $type = 'PhocaDiscountProduct';

	protected function getInput() {
		$html 	= [];
		$url 	= 'index.php?option=com_phocacart&view=itema&format=json&tmpl=component&'. Session::getFormToken().'=1';
		$attr 	= $this->element['class'] ? ' class="'.htmlspecialchars((string) $this->element['class'], ENT_QUOTES, 'UTF-8').'"' : '';

		$id 	= $this->form->getValue('id');

		$value = '';
		if ((int)$id > 0) {
			$relatedOption	= DiscountCart::getDiscountProductsById((int)$id);
			if(!empty($relatedOption)) {
				$i = 0;
				foreach($relatedOption as $k => $v) {
					if ($i > 0) {
						$value .= ',';
					}
					$value .= (int)$v->id . ':'. $v->title .' ('.$v->categories_title.')';
					$i++;
				}
			}
		}

		$document = Factory::getApplication()->getDocument();
		$wa = $document->getWebAssetManager();
		$wa->usePreset('choicesjs');
		$wa->registerAndUseScript('com_phocacart.phocaselect', 'media/com_phocacart/js/select/phocaselect.js', ['version' => 'auto']);
		$wa->registerAndUseStyle('com_phocacart.phocaselect', 'media/com_phocacart/js/select/phocaselect.css', ['version' => 'auto']);
		Text::script('COM_PHOCACART_SKU');
		Text::script('COM_PHOCACART_EAN');

		$document->addScriptOptions('phLang', array(
			'COM_PHOCACART_NO_MATCHES_FOUND' => Text::_('COM_PHOCACART_NO_MATCHES_FOUND'),
			'COM_PHOCACART_PLEASE_ENTER' => Text::_('COM_PHOCACART_PLEASE_ENTER'),
			'COM_PHOCACART_S_MORE_CHARACTER' => Text::_('COM_PHOCACART_S_MORE_CHARACTER'),
			'COM_PHOCACART_PLEASE_DELETE' => Text::_('COM_PHOCACART_PLEASE_DELETE'),
			'COM_PHOCACART_S_CHARACTER' => Text::_('COM_PHOCACART_S_CHARACTER'),
			'COM_PHOCACART_YOU_CAN_ONLY_SELECT' => Text::_('COM_PHOCACART_YOU_CAN_ONLY_SELECT'),
			'COM_PHOCACART_S_ITEM' => Text::_('COM_PHOCACART_S_ITEM'),
			'COM_PHOCACART_LOADING_MORE_RESULTS' => Text::_('COM_PHOCACART_LOADING_MORE_RESULTS'),
			'COM_PHOCACART_SEARCHING' => Text::_('COM_PHOCACART_SEARCHING')
		));
		$document->addScriptOptions('phVars', array('uriRoot' => Uri::root()));

		$html[] = '<div class="phoca-select-field">';
		$html[] = '<select id="'.htmlspecialchars($this->id, ENT_QUOTES, 'UTF-8').'" data-phoca-select="product" data-url="'.htmlspecialchars($url, ENT_QUOTES, 'UTF-8').'" data-value-name="'.htmlspecialchars($this->name, ENT_QUOTES, 'UTF-8').'" data-split="," multiple'.$attr.'>';
		foreach (explode(',', $value) as $selected) {
			$separator = strpos($selected, ':');
			if ($separator === false || (int) substr($selected, 0, $separator) < 1) {
				continue;
			}
			$html[] = '<option value="'.(int) substr($selected, 0, $separator).'" selected>'.htmlspecialchars(substr($selected, $separator + 1), ENT_QUOTES, 'UTF-8').'</option>';
		}
		$html[] = '</select>';
		$html[] = '</div>'. "\n";
		return implode("\n", $html);
	}
}
?>
