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

use Phoca\Component\Phocacart\Administrator\Currency\Currency;
use Phoca\Component\Phocacart\Administrator\Region\Region;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\FormField;

class PhocacartCurrenciesField extends FormField
{
	protected $type 		= 'PhocacartCurrencies';

	protected function getInput() {

		$db =Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class);

		$id = (int) $this->form->getValue('id');

		if (isset($this->element['table'])) {
			switch (strtolower($this->element['table'])) {
				case "payment":
				default:
					$table = 'payment';
				break;
			/*
				case "zone":
					$table = 'zone';
				break;

				case "shipping":
				default:
					$table = 'shipping';
				break;*/
			}
		} else {
			$table = 'payment';
		}

		$activeCurrencies = [];
		if ((int)$id > 0) {
			$activeCurrencies	= Currency::getFieldCurrencies($id, 1, $table);
		}


		$query = 'SELECT a.id AS value, a.title AS text'
				.' FROM #__phocacart_currencies AS a'
				. ' ORDER BY a.id';
		$db->setQuery($query);
		$currencies = $db->loadObjectList();
		$data               = $this->getLayoutData();
		$data['options']    = (array)$currencies;
		$data['value']      = $activeCurrencies;

        return $this->getRenderer($this->layout)->render($data);

		//return Region::getAllRegionsSelectBox($this->name.'[]', $this->id, $activeCurrencies, NULL,'id' );
	}
}
?>
