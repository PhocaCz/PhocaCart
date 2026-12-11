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
use Phoca\Component\Phocacart\Administrator\Category\Category as PhocaCategory;
use Phoca\Component\Phocacart\Administrator\Discount\DiscountCart;
use Joomla\CMS\Form\FormField;
use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;

if (! class_exists('PhocaCategory')) {
}

class PhocaDiscountCategoryField extends FormField
{
	protected $type 		= 'PhocaDiscountCategory';

	protected function getInput() {

		$db = Factory::getContainer()->get('DatabaseDriver');

       //build the list of categories
		$query = 'SELECT a.title AS text, a.id AS value, a.parent_id as parentid'
		. ' FROM #__phocacart_categories AS a'
		. ' WHERE a.published = 1'
		. ' ORDER BY a.ordering';
		$db->setQuery( $query );
		$data = $db->loadObjectList();

		$id 	= $this->form->getValue('id');
		$catId	= -1;


		$required	= ((string) $this->element['required'] == 'true') ? TRUE : FALSE;
		$javascript = '';
		$tree = [];
		$text = '';
		$tree = PhocaCategory::CategoryTreeOption($data, $tree, 0, $text, $catId);


		$relatedOption = [];
		if ((int)$id > 0) {
			$relatedOption	= DiscountCart::getDiscountCatsById((int)$id);
		}


		$data               = $this->getLayoutData();
		$data['options']    = (array)$tree;
		$data['value']      = $relatedOption;

		return $this->getRenderer($this->layout)->render($data);


		//return HTMLHelper::_('select.genericlist', $tree, $this->name, 'class="form-select" size="4" multiple="multiple"'. $javascript, 'value', 'text', $relatedOption, $id);
	}
}
?>
