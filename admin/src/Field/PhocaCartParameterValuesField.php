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
use Phoca\Component\Phocacart\Administrator\Parameter\Parameter;
use Joomla\CMS\Factory;

if (! class_exists('Parameter')) {
}

$lang = Factory::getLanguage();
$lang->load('com_phocacart');

use Joomla\CMS\Form\Field\ListField;

defined('_JEXEC') or die();

class PhocaCartParameterValuesField extends ListField
{
	protected $type 		= 'PhocaCartParameterValues';

	protected function getOptions()
	{
		$parameterId = (int)$this->element['parameterid'];
		$options = Parameter::getAllParameterValuesList($parameterId, 'a.id');
		return array_merge(parent::getOptions(), $options);
	}

/*	protected function getInput() {

		$id = (int) $this->form->getValue('id');
		$parameterId = (int)$this->element['parameterid'];

		$attr 	= $this->element['class'] ? ' class="'.(string) $this->element['class'].'"' : ' class="form-select"';
		$attr 	.= $this->element['size'] ? ' size="'.(int) $this->element['size'].'"' : '';
		$attr 	.= ((string) $this->element['required'] == 'true') ? ' required aria-required="true"' : '';
		$attr 	.= ((string) $this->element['multiple'] == 'true') ? ' multiple="multiple"' : '';

		$activeParameters = [];
		if ((int)$id > 0) {
			$activeParameters	= Parameter::getParameterValues($id, $parameterId, 1);
		}

		//return Parameter::getAllParameterValuesSelectBox($this->name, $this->id, $parameterId, $activeParameters, $attr, 'a.id');


		$parameters 		= Parameter::getAllParameterValuesList($parameterId, 'a.id');
		$data               = $this->getLayoutData();
		$data['options']    = (array)$parameters;
		$data['value']      = $activeParameters;

		return $this->getRenderer($this->layout)->render($data);



	}*/

}
?>
