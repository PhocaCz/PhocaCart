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
use Phoca\Component\Phocacart\Administrator\Payment\Payment;
use Phoca\Component\Phocacart\Administrator\Shipping\Shipping;
use Joomla\CMS\Form\FormField;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Session\Session;

class PhocaPluginMethodField extends FormField
{
	protected $type 		= 'PhocaPluginMethod';

	protected function getInput() {

		$plugintype	= 1;
		if (isset($this->element['plugintype']) && $this->element['plugintype'] > 0) {
			$plugintype 	= $this->element['plugintype'];// 1 Payment, 2 Shipping
		}

		if ($plugintype == 2) {
			$text	= Text::_('COM_PHOCACART_LOADING_SHIPPING_METHOD_OPTIONS_PLEASE_WAIT');
			$url 	= 'index.php?option=com_phocacart&view=parama&type='.(int)$plugintype.'&format=json&tmpl=component&'. Session::getFormToken().'=1';
		} else {
			$text	= Text::_('COM_PHOCACART_LOADING_PAYMENT_METHOD_OPTIONS_PLEASE_WAIT');
			$url 	= 'index.php?option=com_phocacart&view=parama&type='.(int)$plugintype.'&format=json&tmpl=component&'. Session::getFormToken().'=1';
		}

		$id = (int) $this->form->getValue('id');
		$method = (string) $this->form->getValue('method');
		if ($plugintype == 2) {
			$methods = Shipping::getShippingPluginMethods();
		} else {
			$methods = Payment::getPaymentPluginMethods();
		}

		$attributes = 'class="form-select ph-js-plugin-method"'
			. ' data-url="' . htmlspecialchars($url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"'
			. ' data-item-id="' . $id . '"'
			. ' data-initial-method="' . htmlspecialchars($method, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"'
			. ' data-loading-text="' . htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"';

		return HTMLHelper::_('select.genericlist', $methods, $this->name, $attributes, 'value', 'text', $this->value, $this->id);
	}
}
?>
