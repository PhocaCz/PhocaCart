<?php
/* @package Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */
namespace Phoca\Component\Phocacart\Site\View\Category;

use Phoca\Component\Phocacart\Site\Helper\CatalogViewHelper;


defined('_JEXEC') or die();

use Phoca\Component\Phocacart\Administrator\Path\Path as PhocaPath;
use Phoca\Component\Phocacart\Administrator\Render\RenderFront;
use Phoca\Component\Phocacart\Administrator\Render\RenderStyle;
use Phoca\Component\Phocacart\Administrator\Route\Route as PhocaRoute;
use Phoca\Component\Phocacart\Administrator\Text\Text as PhocaText;
use Joomla\CMS\MVC\View\HtmlView;
use Joomla\CMS\Layout\FileLayout;
use Joomla\CMS\Factory;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Plugin\PluginHelper;
use Phoca\Component\Phocacart\Administrator\Dispatcher\EventDispatcher;
use Phoca\Component\Phocacart\Administrator\Event;
// jimport( 'joomla.application.component.view');
// jimport( 'joomla.filesystem.folder' );
// jimport( 'joomla.filesystem.file' );
class RawView extends HtmlView
{
	protected $category;
	protected $subcategories;
	protected $items;
	protected $t;
	protected $r;
	protected $p;
	protected $s;

	function display($tpl = null) {


		$layoutAl 					= new FileLayout('alert', null, array('component' => 'com_phocacart'));
		$app						= Factory::getApplication();
		$this->p 					= $app->getParams();
		$this->s					= RenderStyle::getStyles();
		$uri 						= Uri::getInstance();
		$model						= $this->getModel();
		$document					= Factory::getApplication()->getDocument();
		$this->t['categoryid']		= $app->getInput()->get( 'id', 0, 'int' );
		$this->t['limitstart']		= $app->getInput()->get( 'limitstart', 0, 'int' );
		$this->t['ajax'] 			= 1;



		// Shared catalog settings
		$this->t = CatalogViewHelper::getSharedOptions($this->p, 'category', $this->t['categoryid'], $this->t['limitstart'], $this->t['ajax']);

		// View-specific settings
		$this->t['columns_subcat_cat'] = $this->p->get('columns_subcat_cat', 3);
		$this->t['cv_display_subcategories'] = $this->p->get('cv_display_subcategories', 5);
		$this->t['cv_subcategories_layout'] = $this->p->get('cv_subcategories_layout', 1);
		$this->t['display_products_all_subcategories'] = $this->p->get('display_products_all_subcategories', 0);

		$this->category = $model->getCategory($this->t['categoryid']);

		if (empty($this->category)) {
			header("HTTP/1.0 404 ".Text::_('COM_PHOCACART_NO_CATEGORY_FOUND'));
			echo $layoutAl->render(array('type' => 'error', 'text' => Text::_('COM_PHOCACART_NO_CATEGORY_FOUND')));
		} else {
			$this->subcategories = $model->getSubcategories($this->t['categoryid']);
			$this->items				= $model->getItemList($this->t['categoryid']);
			$this->t['pagination']		= $model->getPagination($this->t['categoryid']);
			$this->t['ordering']		= $model->getOrdering();
			$this->t['layouttype']		= $model->getLayoutType();

			$this->t['layouttypeactive'] 	= RenderFront::setActiveLayoutType($this->t['layouttype']);
			$this->t['columns_cat'] 		= $this->t['layouttype'] == 'grid' ? $this->t['columns_cat'] : 1;
			$this->t['columns_cat_mobile'] 	= $this->t['layouttype'] == 'grid' ? $this->t['columns_cat_mobile'] : 1;


			$uri->delVar('format');// !!! REMOVE format parameter because return url needs to go to standard html
			$this->t['action']			= $uri->toString();
			//$this->t['actionbase64']	= base64_encode(htmlspecialchars($this->t['action']));
			$this->t['actionbase64']	= base64_encode($this->t['action']);
			$this->t['linkcheckout']	= Route::_(PhocaRoute::getCheckoutRoute(0, (int)$this->t['categoryid']));
			$this->t['linkcomparison']	= Route::_(PhocaRoute::getComparisonRoute(0, (int)$this->t['categoryid']));
			$this->t['linkwishlist']	= Route::_(PhocaRoute::getWishListRoute(0, (int)$this->t['categoryid']));
			$this->t['limitstarturl'] 	= $this->t['limitstart'] > 0 ? '&start='.$this->t['limitstart'] : '';
			$this->t['pathcat'] 		= PhocaPath::getPath('categoryimage');
			$this->t['pathitem'] 		= PhocaPath::getPath('productimage');



			$model->hit((int)$this->t['categoryid']);

			// Plugins ------------------------------------------
			$this->t['event']		= new \stdClass();
			$results = EventDispatcher::dispatch(new Event\View\Category\BeforeHeader('com_phocacart.category', $this->items, $this->p));
			$this->t['event']->onCategoryBeforeHeader = trim(implode("\n", $results));

			$results = EventDispatcher::dispatch(new Event\View\Category\BeforePaginationTop('com_phocacart.category', $this->items, $this->p));
			$this->t['event']->onCategoryBeforePaginationTop = trim(implode("\n", $results));
			// Foreach values are rendered in default foreaches

			// Layout plugins - completely new layout including foreach
			$this->t['pluginlayout']        = false;
			if ($this->t['category_layout_plugin'] != '') {
				$this->t['category_layout_plugin']     = PhocaText::filterValue($this->t['category_layout_plugin'], 'alphanumeric2');
				$this->t['pluginlayout'] 	        	= PluginHelper::importPlugin('pcl', $this->t['category_layout_plugin']);
			}
			if ($this->t['pluginlayout']) {
				$this->t['show_switch_layout_type'] = 0;
			}
			// END Plugins --------------------------------------

			parent::display($tpl);
		}

	}
}
?>
