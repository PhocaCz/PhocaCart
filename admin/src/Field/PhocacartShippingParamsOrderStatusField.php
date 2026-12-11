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

use Phoca\Component\Phocacart\Administrator\Order\OrderStatus;
use Phoca\Component\Phocacart\Administrator\Shipping\Shipping;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\FormField;
use Joomla\Registry\Registry;

class PhocacartShippingParamsOrderStatusField extends FormField
{
	protected $type 		= 'PhocacartShippingParamsOrderStatus';

	protected function getInput() {

		//$id = (int) $this->form->getValue('id');

		// AJAX POWERED PARAMETER
		$app 		= Factory::getApplication();
		$id 		= (int)$app->getInput()->post->get('id');// Get ID from shipping method
		$method 	= $app->getInput()->post->get('method');

		$activeMethods = [];
		if ($id > 0) {

			$db =Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class);


			$query = 'SELECT a.params';
			$query .= ' FROM #__phocacart_shipping_methods AS a'
					.' WHERE a.id = '.$id;
			$db->setQuery($query);

			$params = $db->loadResult();

			$registry = new Registry;
			$registry->loadString($params);
			$params = $registry;

			$activeMethods = $params->get('status_zero', array());

		}

		$statuses 			= OrderStatus::getOptions();

		$data               = $this->getLayoutData();
		$data['options']    = $statuses;
		$data['value']      = $activeMethods;


		return $this->getRenderer($this->layout)->render($data);

		//return Shipping::getAllShippingMethodsSelectBox($this->name.'[]', $this->id, $activeMethods, NULL,'id' );
	}
}
?>
