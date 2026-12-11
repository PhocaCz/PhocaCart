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
use Phoca\Component\Phocacart\Administrator\Country\Country;
use Joomla\CMS\Form\FormField;

class PhocaCartCountriesField extends FormField
{
	protected $type 		= 'PhocaCartCountries';

	protected function getInput() {

		$id = (int) $this->form->getValue('id');

		if (isset($this->element['table'])) {
			switch (strtolower($this->element['table'])) {
				case "payment":
					$table = 'payment';
				break;

				case "zone":
					$table = 'zone';
				break;

				case "shipping":
				default:
					$table = 'shipping';
				break;
			}
		} else {
			$table = 'shipping';
		}

		$activeCountries = [];
		if ((int)$id > 0) {
			$activeCountries	= Country::getCountries($id, 1, $table);
		}

		$countries             = Country::getAllCountries();
		$data               = $this->getLayoutData();
		$data['options']    = (array)$countries;
		$data['value']      = $activeCountries;

        return $this->getRenderer($this->layout)->render($data);

		//return Country::getAllCountriesSelectBox($this->name.'[]', $this->id, $activeCountries, NULL,'id' );
	}
}
?>
