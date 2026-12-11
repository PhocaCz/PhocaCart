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
use Joomla\CMS\Form\FormField;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
// jimport('joomla.form.formfield');
class PhocaColorTextField extends FormField
{
	public $type = 'PhocaColorText';

	protected function getInput() {
		$html 			= [];
		//$managerOutput	= $this->element['manager'] ? '&amp;manager='.(string)$this->element['manager'] : '';
		//$group 			= UtilsSettings::getManagerGroup((string) $this->element['manager']);
		$textButton		= 'COM_PHOCACART_FORM_SELECT_COLOR';
		$buttonLabel = htmlspecialchars(Text::_($textButton), ENT_QUOTES, 'UTF-8');

		$app = Factory::getApplication();
		$wa = $app->getDocument()->getWebAssetManager();
		$wa->useScript('core');
		$wa->registerAndUseStyle('com_phocacart.colorpicker', 'media/com_phocacart/js/colorpicker/phocacolorpicker.css', ['version' => 'auto']);
		$wa->registerAndUseScript('com_phocacart.colorpicker', 'media/com_phocacart/js/colorpicker/phocacolorpicker.js', ['version' => 'auto'], ['defer' => true]);
		Text::script('COM_PHOCACART_FORM_SELECT_COLOR');
		Text::script('COM_PHOCACART_CLOSE');
		Text::script('COM_PHOCACART_CLEAR');

		$onchange 		= (string) $this->element['onchange'];
		$size     		= ($v = $this->element['size']) ? ' size="' . $v . '"' : '';
		$class    		= ($v = $this->element['class']) ? ' class="' . $v . ' phColorText"' : 'class="text_area phColorText"';
		$required 		= ($v = $this->element['required']) ? ' required="required"' : '';


		$idA = 'phColorText';
		$value = htmlspecialchars((string) $this->value, ENT_QUOTES, 'UTF-8');
		$fieldId = htmlspecialchars((string) $this->id, ENT_QUOTES, 'UTF-8');
		$fieldName = htmlspecialchars((string) $this->name, ENT_QUOTES, 'UTF-8');

		$html[] = '<span class="ph-colorpicker-control"><input type="text" ' . $required . ' id="' . $fieldId . '" name="' . $fieldName . '"'
			. ' value="' . $value . '"' . $size . $class . ' />';
		$html[] = '<button type="button" title="' . $buttonLabel . '" aria-label="' . $buttonLabel . '" aria-haspopup="dialog" aria-expanded="false" data-color-target="' . $fieldId . '" class="phColorTextPickerButton">'
			. '<span class="ph-colorpicker-trigger-icon" aria-hidden="true"></span></button></span>';

		return implode("\n", $html);
	}
}
?>
