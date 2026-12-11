<?php
namespace Phoca\Component\Phocacart\Administrator\Field;


use Phoca\Component\Phocacart\Administrator\Product\Product;
use Phoca\Component\Phocacart\Administrator\Related\Related;
use Phoca\Component\Phocacart\Administrator\Text\Text as PhocaText;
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
if (! class_exists('Related')) {
}
if (! class_exists('Product')) {
}

if (! class_exists('PhocaText')) {
}


class PhocaSelectItemField extends FormField
{
	public $type = 'PhocaSelectItem';

	public function getInput() {


		$html 	= [];
		$url 	= 'index.php?option=com_phocacart&view=itema&format=json&tmpl=component&'. Session::getFormToken().'=1';

		$attr 	= $this->element['class'] ? ' class="'.htmlspecialchars((string) $this->element['class'], ENT_QUOTES, 'UTF-8').'"' : '';
		$attr  .= $this->element['required'] ? ' required aria-required="true"' : '';


		$related = $this->element['related'] ? true : false;

		// Be aware
		// multiple = true -> name will be $this->name = jform[related][]
		// multiple = false -> name will be $this->name = jform[related]


		$maxSize = isset($this->element['maxsize']) &&  (int)$this->element['maxsize'] > 0 ? (int)$this->element['maxsize'] : 0;


		$value = '';
		if ($related) {
			// Related product - select related products by "parent" product ID
			$id 	= $this->form->getValue('id');
			$value = $this->value;
		} else {
			// Standard product - only select one product by ID
			$product = Product::getProductByProductId((int)$this->value);
			if(isset($product->id)) {
				$value .= (int)$product->id . ':'.PhocaText::filterValue($product->title, 'text') .' ('.PhocaText::filterValue($product->categories_title, 'text').')';
			}
			$id = (int)$this->value;
		}
		$productIdAttribute = $related && (int) $id > 0 ? ' data-product-id="'.(int) $id.'"' : '';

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
		$initialItems = is_array($value) ? $value : explode('[|]', (string) $value);
		$html[] = '<div class="phoca-select-field">';
		$html[] = '<select id="'.htmlspecialchars($this->id, ENT_QUOTES, 'UTF-8').'" name="'.htmlspecialchars($this->name, ENT_QUOTES, 'UTF-8').'" data-phoca-select="product" data-url="'.htmlspecialchars($url, ENT_QUOTES, 'UTF-8').'"'.$productIdAttribute.' data-split="[|]"'.($this->multiple ? ' multiple' : '').($maxSize > 0 ? ' data-max-items="'.$maxSize.'"' : '').$attr.'>';
		foreach ($initialItems as $selected) {
			$selected = (string) $selected;
			$separator = strpos($selected, ':');
			if ($separator === false) {
				continue;
			}
			$productId = (int) substr($selected, 0, $separator);
			if ($productId < 1) {
				continue;
			}
			$html[] = '<option value="'.$productId.'" selected>'.htmlspecialchars(substr($selected, $separator + 1), ENT_QUOTES, 'UTF-8').'</option>';
		}
		$html[] = '</select>';
		$html[] = '</div>'. "\n";


		return implode("\n", $html);
	}

	public function getInputWithoutFormData() {

		$this->value				= '';
		$this->id					= 'copy_attributes';
		$this->name					= 'copy_attributes';
		$this->element['related']	= false;
		$this->element['class']		= '';
		$this->element['size']		= '';
		$this->element['required']	= '';
		$this->element['onchange']	= '';
		// Keep the modal copy control as a multiple select limited to one item.
		$this->element['maxsize']	= 1; // Multiple but only one item
		$this->multiple				= true;
		return $this->getInput();
	}
}

