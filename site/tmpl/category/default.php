<?php
/* @package Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;

defined('_JEXEC') or die();
use Phoca\Component\Phocacart\Administrator\Attribute\Attribute;
use Phoca\Component\Phocacart\Administrator\Discount\DiscountCart;
use Phoca\Component\Phocacart\Administrator\Discount\DiscountProduct;
use Phoca\Component\Phocacart\Administrator\Image\Image;
use Phoca\Component\Phocacart\Administrator\Manufacturer\Manufacturer;
use Phoca\Component\Phocacart\Administrator\Price\Price;
use Phoca\Component\Phocacart\Administrator\Render\RenderFront;
use Phoca\Component\Phocacart\Administrator\Route\Route as PhocaRoute;
use Phoca\Component\Phocacart\Administrator\Stock\Stock;
use Phoca\Component\Phocacart\Administrator\Tag\Tag;
use Phoca\Component\Phocacart\Administrator\Text\Text as PhocaText;
use Phoca\Component\Phocacart\Administrator\Utils\UtilsInfo;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Layout\FileLayout;
use Joomla\CMS\Language\Text;
use Joomla\Registry\Registry;
use Phoca\Component\Phocacart\Administrator\Dispatcher\EventDispatcher;
use Phoca\Component\Phocacart\Administrator\Event;

$layoutC 	= new FileLayout('button_compare', null, array('component' => 'com_phocacart'));
$layoutW 	= new FileLayout('button_wishlist', null, array('component' => 'com_phocacart'));
$layoutQVB 	= new FileLayout('button_quickview', null, array('component' => 'com_phocacart'));
$layoutS	= new FileLayout('product_stock', null, array('component' => 'com_phocacart'));
$layoutPOQ	= new FileLayout('product_order_quantity', null, array('component' => 'com_phocacart'));
$layoutR	= new FileLayout('product_rating', null, array('component' => 'com_phocacart'));
$layoutAI	= new FileLayout('button_add_to_cart_icon', null, array('component' => 'com_phocacart'));
$layoutIL	= new FileLayout('items_list', null, array('component' => 'com_phocacart'));
$layoutIGL	= new FileLayout('items_gridlist', null, array('component' => 'com_phocacart'));
$layoutIG	= new FileLayout('items_grid', null, array('component' => 'com_phocacart'));
$layoutAAQ	= new FileLayout('popup_container_iframe', null, array('component' => 'com_phocacart'));

// HEADER - NOT AJAX
if (!$this->t['ajax']) {
	echo '<div id="ph-pc-category-box" class="pc-view pc-category-view'.$this->p->get( 'pageclass_sfx' ).'">';
	$c = isset($this->t['categories']) ? count($this->t['categories']) : 0;
	echo $this->loadTemplate('header');
	echo $this->loadTemplate('subcategories');
	echo '<div id="phItemsBox">';
}

echo $this->loadTemplate('pagination_top');


// ITEMS a) items displayed by layout plugin, b) items displayed common way, c) no items found
if (!empty($this->items) && $this->t['pluginlayout']) {
	$pluginOptions = [];
	$dLA = [];
	EventDispatcher::dispatch(new Event\Layout\Category\GetOptions('com_phocacart.category', $pluginOptions, [
		'pluginname' => $this->t['category_layout_plugin'],
	]));

	if (isset($pluginOptions['layouttype']) && $pluginOptions['layouttype'] != '') {
		$this->t['layouttype'] = PhocaText::filterValue($pluginOptions['layouttype'], 'alphanumeric5');
	}

	$lt			= $this->t['layouttype'];
	$dLA['t'] 	= $this->t;
	$dLA['s'] 	= $this->s;

	echo '<div id="phItems" class="ph-items '.$lt.'">';

	EventDispatcher::dispatch(new Event\Layout\Category\InsideLayout('com_phocacart.category', $this->items, $dLA, [
		'pluginname' => $this->t['category_layout_plugin'],
	]));

	echo $this->loadTemplate('pagination');

	echo '</div>'. "\n"; // end items

} else if (!empty($this->items)) {

	$catalogState = new \stdClass();
	$renderPagination = function (array $t): string {
		$this->t = $t;
		return $this->loadTemplate('pagination');
	};
	$layout = new FileLayout('phocacart.catalog.items', null, ['component' => 'com_phocacart']);
	echo $layout->render([
		't' => $this->t,
		's' => $this->s,
		'p' => $this->p,
		'items' => $this->items,
		'viewType' => 'Category',
		'state' => $catalogState,
		'renderPagination' => $renderPagination,
	]);
	$this->t['categoryid'] = $catalogState->categoryId;
	if ($catalogState->popupAskAQuestion !== null) {
		$popupAskAQuestion = $catalogState->popupAskAQuestion;
	}
}

// BOTTOM DESCRIPTION
if ($this->category[0]->description_bottom) {
?>
	<div class="ph-desc-bottom"><?php echo HTMLHelper::_('content.prepare', $this->category[0]->description_bottom); ?></div>
<?php
}



// FOOTER - NOT AJAX
if (!$this->t['ajax']) {
	echo '</div>';// end #phItemsBox
	echo '</div>';// end #ph-pc-category-box

	echo '<div id="phContainer"></div>';

	if (isset($popupAskAQuestion) && $popupAskAQuestion == 2) {

		echo '<div id="phContainerPopup">';
		$d						= [];
		$d['id']				= 'phAskAQuestionPopup';
		$d['title']				= Text::_('COM_PHOCACART_ASK_A_QUESTION');
		$d['icon']				= $this->s['i']['question-sign'];
		$d['t']					= $this->t;
		$d['s']					= $this->s;
		echo $layoutAAQ->render($d);
		echo '</div>';// end phContainerPopup
	}

	echo '<div>&nbsp;</div>';
	echo UtilsInfo::getInfo();
}
