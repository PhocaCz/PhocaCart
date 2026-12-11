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
use Phoca\Component\Phocacart\Administrator\Attribute\Attribute;
use Joomla\CMS\Form\FormField;

class PhocaAttributesField extends FormField
{
	protected $type 		= 'PhocaAttributes';

	protected function getInput() {
		
		$id = (int) $this->form->getValue('id');

		$activeAttributes = [];
		if ((int)$id > 0) {
			$activeAttributes	= Attribute::getAttributesById($id, 1);
		}
			
		return Attribute::getAllAttributesSelectBox($this->name.'[]', $this->id, $activeAttributes, NULL,'id' );
	}
}
?>