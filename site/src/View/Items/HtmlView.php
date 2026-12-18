<?php
/* @package Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license   http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license   http://www.gnu.org/copyleft/gpl.html GNU/GPL
 *
 * Why Items View or why category view? Category view always has category ID,
 * but items view is here for filtering and searching and this can be without category ID
 */
namespace Phoca\Component\Phocacart\Site\View\Items;

use Phoca\Component\Phocacart\Site\Helper\CatalogViewHelper;


defined('_JEXEC') or die();
use Phoca\Component\Phocacart\Administrator\Path\Path as PhocaPath;
use Phoca\Component\Phocacart\Administrator\Render\RenderFront;
use Phoca\Component\Phocacart\Administrator\Render\RenderJs;
use Phoca\Component\Phocacart\Administrator\Render\RenderMedia;
use Phoca\Component\Phocacart\Administrator\Render\RenderStyle;
use Phoca\Component\Phocacart\Administrator\Route\Route as PhocaRoute;
use Phoca\Component\Phocacart\Administrator\Text\Text as PhocaText;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Factory;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Plugin\PluginHelper;
use Phoca\Component\Phocacart\Administrator\Dispatcher\EventDispatcher;
use Phoca\Component\Phocacart\Administrator\Event;
// jimport('joomla.application.component.view');
// jimport('joomla.filesystem.folder');
// jimport('joomla.filesystem.file');
class HtmlView extends BaseHtmlView
{
    protected $category;
    //protected $subcategories;
    protected $items;
    protected $t;
    protected $r;
    protected $p;
    protected $s;

    function display($tpl = null) {


        $app                   = Factory::getApplication();
        $this->p               = $app->getParams();
        $this->s               = RenderStyle::getStyles();
        $uri                   = Uri::getInstance();
        $model                 = $this->getModel();
        $document              = Factory::getApplication()->getDocument();
        $this->t['categoryid'] = $app->getInput()->get('id', 0, 'int');// optional
        $this->t['limitstart'] = $app->getInput()->get('limitstart', 0, 'int');
        $this->t['ajax']       = 0;



        // Shared catalog settings
		$this->t = CatalogViewHelper::getSharedOptions($this->p, 'items', $this->t['categoryid'], $this->t['limitstart'], $this->t['ajax']);

		// View-specific settings
		$this->t['small_image_width'] = $this->p->get('small_image_width', 180);
		$this->t['small_image_height'] = $this->p->get('small_image_height', 120);

        $this->items = $model->getItemList();

        $this->t['pagination']       = $model->getPagination();




        $this->t['ordering']         = $model->getOrdering();
        $this->t['layouttype']       = $model->getLayoutType();
        $this->t['layouttypeactive'] = RenderFront::setActiveLayoutType($this->t['layouttype']);
        $this->t['columns_cat']      = $this->t['layouttype'] == 'grid' ? $this->t['columns_cat'] : 1;
        $this->t['columns_cat_mobile']      = $this->t['layouttype'] == 'grid' ? $this->t['columns_cat_mobile'] : 1;

        $this->t['action'] = $uri->toString();
        //$this->t['actionbase64']			= base64_encode(htmlspecialchars($this->t['action']));
        $this->t['actionbase64']   = base64_encode($this->t['action']);
        $this->t['linkcheckout']   = Route::_(PhocaRoute::getCheckoutRoute(0));
        $this->t['linkcomparison'] = Route::_(PhocaRoute::getComparisonRoute(0));
        $this->t['linkwishlist']   = Route::_(PhocaRoute::getWishListRoute(0));
        $this->t['limitstarturl']  = $this->t['limitstart'] > 0 ? '&start=' . $this->t['limitstart'] : '';

        $this->t['image_items_view'] = $this->p->get('image_items_view', '');
        $this->t['image_items_view'] = $this->t['image_items_view'] != '' ? Uri::base(true) . '/' . $this->t['image_items_view'] : '';

        $media = RenderMedia::getInstance('main');
        $media->loadBase();
        //$media->loadChosen();
        $media->loadProductHover();

        RenderJs::renderAjaxAddToCart();
        //RenderJs::renderAjaxUpdateCart();// used only in POS
        RenderJs::renderAjaxAddToCompare();
        RenderJs::renderAjaxAddToWishList();
        // Moved to JS RenderJs::renderSubmitPaginationTopForm($this->t['action'], '#phItemsBox');

        if ((int)$this->t['category_askquestion'] > 0) {
            RenderJs::renderAjaxAskAQuestion();
            if ($this->t['popup_askquestion'] == 1) {
                $media->loadWindowPopup();
            }
        }

        $touchSpinJs = $media->loadTouchSpin('quantity', $this->s['i']);// only css, js will be loaded in ajax success
        $media->loadPhocaSwapImage($this->t['dynamic_change_image']);


        if ($this->t['hide_attributes_category'] == 0) {
            $media->loadPhocaAttribute(1);
            $media->loadPhocaAttributeRequired(1); // Some of the attribute can be required and can be a image checkbox
        }


        /*	if ($this->t['dynamic_change_price'] == 1) {
                // items == category -> this is why items has class: ph-category-price-box (to have the same styling)
                RenderJs::renderAjaxChangeProductPriceByOptions(0, 'Items', 'ph-category-price-box');// We need to load it here
            }
            if ($this->t['dynamic_change_stock'] == 1) {
                RenderJs::renderAjaxChangeProductStockByOptions(0, 'Items', 'ph-item-stock-box');
            }*/

     /*   if ($this->t['dynamic_change_id'] == 1 || $this->t['dynamic_change_price'] == 1 || $this->t['dynamic_change_stock'] == 1) {
            RenderJs::renderAjaxChangeProductDataByOptions((int)$this->item[0]->id, 'Items', 'ph-category-data-box');
        }*/

        // CHANGE PRICE FOR ITEM QUICK VIEW
        if ($this->t['display_quickview'] == 1 || $this->t['category_addtocart'] == 104) {
            RenderJs::renderAjaxQuickViewBox();

            // CHANGE PRICE FOR ITEM QUICK VIEW
            /*if ($this->t['dynamic_change_price'] == 1) {
                RenderJs::renderAjaxChangeProductPriceByOptions(0, 'ItemQuick', 'ph-item-price-box');// We need to load it here
            }
            if ($this->t['dynamic_change_stock'] == 1) {
                RenderJs::renderAjaxChangeProductStockByOptions(0, 'ItemQuick', 'ph-item-stock-box');
            }*/

           /* if ($this->t['dynamic_change_id'] == 1 || $this->t['dynamic_change_price'] == 1 || $this->t['dynamic_change_stock'] == 1) {
                RenderJs::renderAjaxChangeProductDataByOptions(0, 'ItemQuick', 'ph-item-data-box');
            }*/


            $media->loadPhocaAttribute(1);                               // We need to load it here
            $media->loadPhocaSwapImage($this->t['dynamic_change_image']);// We need to load it here in ITEM (QUICK VIEW) VIEW
        }

        $media->loadPhocaMoveImage($this->t['switch_image_category_items']);// Move (switch) images in CATEGORY, ITEMS VIEW

        $media->loadSpec();


        $this->_prepareDocument();
        $this->t['pathcat']  = PhocaPath::getPath('categoryimage');
        $this->t['pathitem'] = PhocaPath::getPath('productimage');
        $this->t['pathpublicfile']       = PhocaPath::getPath('publicfile');
        $this->t['display_file_play']    = $this->p->get('display_file_play', 1);
        $this->t['display_audio_player'] = RenderFront::isAudioPlayerEnabled(2);
        if ($this->t['display_audio_player']) {
            RenderFront::renderAudioPlayerAssets();
        }
        $this->t['display_audio_player_dock'] = RenderFront::isAudioDockEnabled();


        // Plugins ------------------------------------------
        $this->t['event']                      = new \stdClass();
        $results                               = EventDispatcher::dispatch(new Event\View\Items\BeforeHeader('com_phocacart.items', $this->items, $this->p));
        $this->t['event']->onItemsBeforeHeader = trim(implode("\n", $results));

        $results                               = EventDispatcher::dispatch(new Event\View\Items\BeforePaginationTop('com_phocacart.items', $this->items, $this->p));
        $this->t['event']->onItemsBeforePaginationTop = trim(implode("\n", $results));
        // Foreach values are rendered in default foreaches

        // Layout plugins - completely new layout including foreach
        $this->t['pluginlayout']        = false;

        if ($this->t['items_layout_plugin'] != '') {
            $this->t['items_layout_plugin']     = PhocaText::filterValue($this->t['items_layout_plugin'], 'alphanumeric2');
            $this->t['pluginlayout'] 	        = PluginHelper::importPlugin('pcl', $this->t['items_layout_plugin']);
        }


		if ($this->t['pluginlayout']) {
            $this->t['show_switch_layout_type'] = 0;
        }
        // END Plugins --------------------------------------




        parent::display($tpl);

        echo $media->returnLazyLoad();// Render all bottom scripts // Must be loaded bottom because of ignoring async in Firefox

    }


    protected function _prepareDocument() {
        $category = false;
        if (isset($this->category[0]) && is_object($this->category[0])) {
            $category = $this->category[0];
        }
        RenderFront::prepareDocument($this->document, $this->p, $category);
    }
}
