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
use Phoca\Component\Phocacart\Administrator\Feed\Feed;
use Joomla\CMS\Form\FormField;
use Joomla\CMS\HTML\HTMLHelper;

class PhocaCartXmlFeedPluginField extends FormField
{
	protected $type 		= 'PhocaCartXmlFeedPlugin';

	protected function getInput() {

		//$document = Factory::getApplication()->getDocument();
		//$id		= $this->form->getValue('id');
		//$method	= $this->form->getValue('method');
		$plugins = Feed::getFeedPluginMethods('', 1);

		return HTMLHelper::_('select.genericlist',  $plugins,  $this->name, 'class="form-select"', 'value', 'text', $this->value, $this->id );
	}
}
?>
