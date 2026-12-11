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
use Phoca\Component\Phocacart\Administrator\Group\Group;
use Joomla\CMS\Form\FormField;
use Joomla\CMS\Form\Field\ListField;
use Joomla\CMS\Language\Text;


class PhocacartGroupsField extends ListField
{
	protected $type 		= 'PhocacartGroups';

	protected function getInput() {
		$groups             = Group::getAllGroups();
		$data               = $this->getLayoutData();
		$data['options']    = (array)$groups;


        // When filtering, standard rules applied
        // When e.g. selecting group for edit form field, we load "Default" group as default value, so different behaviour to filtering
		$multiple	= ((string) $this->element['multiple'] == 'true') ? TRUE : FALSE;
		if ($this->group == 'filter' && $multiple) {
			$item = new \StdClass();
			$item->value = '';
			$item->text = Text::_('COM_PHOCACART_SELECT_GROUP');
            array_unshift($data['options'], $item);

		}

		if ($this->value) {
			$data['value']      = $this->value;
		} else {
			$tableType	= (int)$this->element['table'];

			switch($tableType) {
				case 1:
					// User table by user_id not by id
					$id	= (int) $this->form->getValue('user_id');
					break;

				default:
					$id	= (int) $this->form->getValue('id');
					break;
			}
			$activeGroups = [];


			if ($id > 0) {
				$activeGroups	= Group::getGroupsById($id, $tableType, 1);
			}

            // Filtering does not set Default Value "Default"
            if ($this->group == 'filter' && $multiple) {
                if (empty($activeGroups)){
                    $activeGroups	= [0 => 0];
                }

            } else {
                if (empty($activeGroups) && (string)$this->element['addempty'] !== 'false') {
				    $activeGroups	= Group::getDefaultGroup(1);
			    }
            }



			$data['value'] = $activeGroups;
		}
		return $this->getRenderer($this->layout)->render($data);
	}
}

