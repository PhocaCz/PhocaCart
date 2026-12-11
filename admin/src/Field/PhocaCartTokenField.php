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
use Phoca\Component\Phocacart\Administrator\Path\Path as PhocaPath;
use Phoca\Component\Phocacart\Administrator\Utils\Utils;
use Joomla\CMS\Form\FormField;

class PhocaCartTokenField extends FormField
{
	protected $type 		= 'PhocaCartToken';

	protected function getInput() {


		// Initialize variables.
		$html = [];

		// Initialize some field attributes.
		$size		= $this->element['size'] ? ' size="'.(int) $this->element['size'].'"' : '';
		$maxLength	= $this->element['maxlength'] ? ' maxlength="'.(int) $this->element['maxlength'].'"' : '';
		$class		= $this->element['class'] ? ' class="'.(string) $this->element['class'].'"' : 'class="form-control"';
		$readonly	= ((string) $this->element['readonly'] == 'true') ? ' readonly="readonly"' : '';
		$disabled	= ((string) $this->element['disabled'] == 'true') ? ' disabled="disabled"' : '';
		$manager	= $this->element['manager'] ? $this->element['manager'] : '';
        $managerPath	= $this->element['managerpath'] ? $this->element['managerpath'] : '';

		$token = Utils::getAndCheckToken($manager, PhocaPath::getPath($managerPath));
        //$token = Utils::getToken($manager);

		if ($this->value == '') {
			$this->value = htmlspecialchars((string)$token);
		}

		// Initialize JavaScript field attributes.
		$onchange = (string) $this->element['onchange'];
		$onchangeOutput = ' onChange="'.(string) $this->element['onchange'].'"';



		$html[] = '<div class="input-append input-group">';
		$html[] = '<input type="text" id="'.$this->id.'" name="'.$this->name.'" value="'. $this->value.'"' .
					' '.$class.$size.$disabled.$readonly.$onchangeOutput.$maxLength.' />';
		/*$html[] = '<a class="btn btn-primary" title="'.Text::_('COM_PHOCADOWNLOAD_SET_TOKEN').'"'
					.' href="javascript:void(0);"'
					.' onclick="javascript:document.getElementById(\''.$this->id.'_id\').value = \''.$token.'\';return true;">'
					. Text::_('COM_PHOCADOWNLOAD_SET_TOKEN').'</a>';*/
		$html[] = '</div>'. "\n";
		return implode("\n", $html);

	}
}
