<?php
/**
 * @package   Phoca Cart
 * @author    Jan Pavelka - https://www.phoca.cz
 * @copyright Copyright (C) Jan Pavelka https://www.phoca.cz
 * @license   http://www.gnu.org/licenses/gpl-2.0.html GNU/GPLv2 and later
 * @cms       Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license   http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 */
namespace Phoca\Component\Phocacart\Administrator\Render;



defined('_JEXEC') or die();

use Phoca\Component\Phocacart\Administrator\Booking\Booking;
use Phoca\Component\Phocacart\Administrator\Currency\Currency;
use Phoca\Component\Phocacart\Administrator\Filter\Filter;
use Phoca\Component\Phocacart\Administrator\Render\RenderIcon;
use Phoca\Component\Phocacart\Administrator\Utils\Utils;
// BACKWARD COMPATIBILITY
use Joomla\CMS\Factory;
use Joomla\CMS\Layout\FileLayout;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Session\Session;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Helper\ModuleHelper;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\Registry\Registry;
use Joomla\CMS\Router\Route;


class RenderMedia
{
    //public $j query = 0;
    protected $document = false;
    protected $p = [];
    protected $t = [];
    protected $format = '';
    protected $view = '';
    protected $load = true;
    protected $scriptAtribute = [];
    protected $scriptAtributeInline = [];
    protected $wa;

    protected $name = '';
    protected static $instances = [];


    public function __construct($name = 'main') {
        $this->name = $name;


        /** @var CMSWebApplicationInterface $app */
$app = Factory::getApplication();
        $this->wa = $app->getDocument()->getWebAssetManager();
        //$params = $app->getParams();// We call media from modules too
        $params                                    = Utils::getComponentParameters();
        $this->p['load_bootstrap']                 = $params->get('load_bootstrap', 1);
        $this->p['load_chosen']                    = $params->get('load_chosen', 0);
        $this->p['load_main_css']                  = $params->get('load_main_css', 1);
        $this->p['load_spec_css']                  = $params->get('load_spec_css', '');
        $this->p['load_rtl_css']                   = $params->get('load_rtl_css', 0);
        $this->p['equal_height']                   = $params->get('equal_height', 1);
        $this->p['display_compare']                = $params->get('display_compare', 0);
        $this->p['display_wishlist']               = $params->get('display_wishlist', 0);
        $this->p['display_quickview']              = $params->get('display_quickview', 0);
        $this->p['display_addtocart_icon']         = $params->get('display_addtocart_icon', 0);
        $this->p['fade_in_action_icons']           = $params->get('fade_in_action_icons', 0);
        $this->p['dynamic_change_image']           = $params->get('dynamic_change_image', 0);
        $this->p['dynamic_change_price']           = $params->get('dynamic_change_price', 0);
        $this->p['dynamic_change_stock']           = $params->get('dynamic_change_stock', 0);
        $this->p['dynamic_change_id']              = $params->get('dynamic_change_id', 0);
        $this->p['dynamic_change_url_attributes']  = $params->get('dynamic_change_url_attributes', 0);
        $this->p['quantity_input_spinner']         = $params->get('quantity_input_spinner', 0);
        $this->p['ajax_pagination_category']       = $params->get('ajax_pagination_category', 0);
        $this->p['ajax_searching_filtering_items'] = $params->get('ajax_searching_filtering_items', 0);

        $this->p['theme']                           = $params->get('theme', 'bs5');
        $this->p['icon_type']                       = $params->get( 'icon_type', 'svg');

        $this->p['pos_focus_input_fields'] = $params->get('pos_focus_input_fields', 0);
        $this->p['pos_filter_category']    = $params->get('pos_filter_category', 1);// reload equal height
        $this->p['lazy_load_category_items'] = $params->get('lazy_load_category_items', 2);
        $this->p['lazy_load_categories']     = $params->get('lazy_load_categories', 2);
        $this->p['pos_server_print']         = $params->get('pos_server_print', 0);
        $this->p['add_cart_method']         = $params->get('add_cart_method', 2);

        //$this->p['load_min_js'] = $params->get('load_min_js', 1);
        $this->t['min']         = '';// Removed, managed by Joomla debug, $this->p['load_min_js'] == 0 ? '' : '.min';


        $this->format   = $app->getInput()->get('format', '', 'string');
        $this->view     = $app->getInput()->get('view', '', 'string');
        $this->document = Factory::getApplication()->getDocument();

        if ($this->format == 'raw' || $this->format == 'json') {
            $this->load = false;
        }

        $this->scriptAtribute       = array('defer' => true, 'async' => true);
        $this->scriptAtributeInline = [];

        $this->document = Factory::getApplication()->getDocument();
        $uri            = Uri::getInstance();
        $action         = $uri->toString();
        // =================
        // Render Page
        // =================


        $oVars   = [];
        $oLang   = [];
        $oParams = [];
        $oLang   = array('COM_PHOCACART_CLOSE' => Text::_('COM_PHOCACART_CLOSE'), 'COM_PHOCACART_ERROR_TITLE_NOT_SET' => Text::_('COM_PHOCACART_ERROR_TITLE_NOT_SET'));

        $oVars['renderPageUrl'] = $action;
        $oVars['token']         = Session::getFormToken();
        $oVars['basePath']      = Uri::base(true);
        $input = Factory::getApplication()->getInput();
        $oVars['ajaxContext'] = [
            'option' => $input->get('option', '', 'cmd'),
            'view' => $input->get('view', '', 'cmd'),
            'id' => $input->get('id', 0, 'int'),
            'catid' => $input->get('catid', 0, 'int'),
            'Itemid' => $input->get('Itemid', 0, 'int'),
        ];
        if ($this->view == 'category' || $this->view == 'items' || $this->view == 'pos') {

            if ($this->view == 'pos') {
                $oVars['renderPageOutput'] = 'phPosContentBox';
            } else {
                $oVars['renderPageOutput'] = 'phItemsBox';
            }
        }
        $oVars['isPOS']                         = (int)Utils::isView('pos');
        $oParams['loadChosen']                  = (int)$this->p['load_chosen'];
        $oParams['ajaxPaginationCategory']      = (int)$this->p['ajax_pagination_category'];
        $oParams['ajaxSearchingFilteringItems'] = (int)$this->p['ajax_searching_filtering_items'];
        $oParams['theme']                       = $this->p['theme'];
        $oParams['iconType']			        = $this->p['icon_type'];
        if($oVars['isPOS']) {
            $oParams['theme'] = 'svg';// media\com_phocacart\js\phoca\j Query.phocaattribute.js line 319
        }
        $oVars['view']                          = $this->view;

        // Change Attribute data
        $oVars['urlCheckoutChangeData'] = Uri::base(true) . '/index.php?option=com_phocacart&task=checkout.changedatabox&format=json&' . Session::getFormToken() . '=1';

        /*
         * typeview
         * if($oVars['isPOS']) {
            // We need to identify POS in AJAX URL Request (when using common controller like checkout, checkout controller is used in POS too)
            // For example: displaying group price depends on logged in user
            // Logged in user in online shop is logged in user
            // Logged in user in POS is vendor, not logged in user so in POS displaying the group price is different
            // Displaying interactive price does not have any effect on real price in checkout
            $oVars['urlCheckoutChangeData'] = Uri::base(true) . '/index.php?option=com_phocacart&task=checkout.changedatabox&format=json&' . Session::getFormToken() . '=1';
        }*/


        $oParams['dynamicChangePrice']           = (int)$this->p['dynamic_change_price'];
        $oParams['dynamicChangeStock']           = (int)$this->p['dynamic_change_stock'];
        $oParams['dynamicChangeId']              = (int)$this->p['dynamic_change_id'];
        $oParams['dynamicChangeImage']           = (int)$this->p['dynamic_change_image'];
        $oParams['dynamicChangeUrlAttributes']   = (int)$this->p['dynamic_change_url_attributes'];
        $oParams['addToCartMethod']              = (int)$this->p['add_cart_method'];

        if ($this->p['theme'] != 'uikit') {

            $this->wa->useScript('bootstrap.modal');
        }

        //$this->document->addScript(Uri::root(true).'/media/com_phocacart/js/phoca/phocacart'.$this->t['min'].'.js');
        //$this->document->addScript(Uri::root(true).'/media/com_phocacart/js/phoca/phocarequest'.$this->t['min'].'.js');
        //$this->document->addScript(Uri::root(true).'/media/com_phocacart/js/filter/j Query.ba-bbq.min.js');
        //HTMLHelper::_('script', 'media/com_phocacart/js/phoca/phocacart' . $this->t['min'] . '.js', array('version' => 'auto'), $this->scriptAtributeInline);
        //HTMLHelper::_('script', 'media/com_phocacart/js/phoca/phocarequest' . $this->t['min'] . '.js', array('version' => 'auto'), $this->scriptAtributeInline);
       // HTMLHelper::_('script', 'media/com_phocacart/js/filter/j Query.ba-bbq.min.js', array('version' => 'auto'), $this->scriptAtributeInline);

        $this->wa->registerAndUseScript('com_phocacart.phocacart', 'media/com_phocacart/js/phoca/phocacart' . $this->t['min'] . '.js', array('version' => 'auto'), $this->scriptAtributeInline);
        $this->wa->registerAndUseScript('com_phocacart.phocacartrequest', 'media/com_phocacart/js/phoca/phocarequest' . $this->t['min'] . '.js', array('version' => 'auto'), $this->scriptAtributeInline);
        //$this->wa->registerAndUseScript('com_phocacart.ba-bbq', 'media/com_phocacart/js/filter/j Query.ba-bbq.js', array('version' => 'auto'), $this->scriptAtributeInline);// Not more used

        // Are filter and search modules enabled - needed because of phocacart.js
        $modPhocaCartFilter = ModuleHelper::getModule('mod_phocacart_filter');
        // Get info if modules are enabled and installed
        $modPhocaCartSearch            = ModuleHelper::getModule('mod_phocacart_search');
        $oVars['mod_phocacart_filter'] = 1;
        if (!$modPhocaCartFilter || (isset($modPhocaCartFilter->id) && (int)$modPhocaCartFilter->id < 1)) {
            $oVars['mod_phocacart_filter'] = 0;
        }

        $oVars['mod_phocacart_search'] = 1;
        if (!$modPhocaCartSearch || (isset($modPhocaCartSearch->id) && (int)$modPhocaCartSearch->id < 1)) {
            $oVars['mod_phocacart_search'] = 0;
        }


        $currency = Currency::getCurrency();
        $oParams['priceFormat'] = [
            'decimals' => (int)$currency->price_decimals,
            'decSymbol' => $currency->price_dec_symbol,
            'thousandsSep' => $currency->price_thousands_sep,
            'currencySymbol' => $currency->price_currency_symbol,
            'prefix' => $currency->price_prefix,
            'suffix' => $currency->price_suffix,
            'format' => (int)$currency->price_format,
        ];
        // $this->document->addScript(Uri::root(true).'/media/com_phocacart/js/phoca/phocafilter'.$this->t['min'].'.js');


        //HTMLHelper::_('script', 'media/com_phocacart/js/phoca/phocafilter' . $this->t['min'] . '.js', array('version' => 'auto'), $this->scriptAtributeInline);
        $this->wa->registerAndUseStyle('com_phocacart.price-slider', 'media/com_phocacart/js/slider/phocaslider.css', ['version' => 'auto']);
		$this->wa->registerAndUseScript('com_phocacart.price-slider', 'media/com_phocacart/js/slider/phocaslider.js', ['version' => 'auto']);
        $this->wa->registerAndUseScript('com_phocacart.phocafilter', 'media/com_phocacart/js/phoca/phocafilter' . $this->t['min'] . '.js', array('version' => 'auto'), $this->scriptAtributeInline);

        if ($this->view == 'pos') {


            $oLang['COM_PHOCACART_WARNING_BOOTSTRAP_JS_LOADED_MORE_THAN_ONCE'] = Text::_('COM_PHOCACART_WARNING_BOOTSTRAP_JS_LOADED_MORE_THAN_ONCE');

            $oLang['COM_PHOCACART_OK']     = Text::_('COM_PHOCACART_OK');
            $oLang['COM_PHOCACART_CANCEL'] = Text::_('COM_PHOCACART_CANCEL');


            $oParams['posFocusInputFields'] = (int)$this->p['pos_focus_input_fields'];
            $oParams['posFilterCategory']   = (int)$this->p['pos_filter_category'];
            $oParams['posServerPrint']      = (int)$this->p['pos_server_print'];
            $oVars['urlOrder']              = Route::_('index.php?option=com_phocacart&view=order&tmpl=component&format=raw');
            //$this->document->addScript(Uri::root(true).'/media/com_phocacart/js/base64/base64'.$this->t['min'].'.js');
            //$this->document->addScript(Uri::root(true).'/media/com_phocacart/js/phoca/phocapos'.$this->t['min'].'.js');

            //HTMLHelper::_('script', 'media/com_phocacart/js/base64/base64' . $this->t['min'] . '.js', array('version' => 'auto'), $this->scriptAtribute);
           // HTMLHelper::_('script', 'media/com_phocacart/js/phoca/phocapos' . $this->t['min'] . '.js', array('version' => 'auto'), $this->scriptAtributeInline);

            $this->wa->registerAndUseScript('com_phocacart.base64', 'media/com_phocacart/js/base64/base64' . $this->t['min'] . '.js', array('version' => 'auto'), $this->scriptAtributeInline);
            $this->wa->registerAndUseScript('com_phocacart.phocapos', 'media/com_phocacart/js/phoca/phocapos' . $this->t['min'] . '.js', array('version' => 'auto'), $this->scriptAtributeInline);

        }

        $this->wa->useScript('core');
        $this->document->addScriptOptions('phLangPC', $oLang);
        $this->document->addScriptOptions('phVarsPC', $oVars);
        $this->document->addScriptOptions('phParamsPC', $oParams);


        // Loaded this way because of possible override by template
        if ($this->format == 'raw' || $this->format == 'json') {

        } else if ($oParams['theme'] == 'svg') {
            $this->document->addHeadLink(HTMLHelper::image('com_phocacart/svg-definitions.svg', '', [], true, 1), 'preload', 'rel', ['as' => 'image', 'type' => 'image/svg+xml']);
        }

        //HTMLHelper::_('image', 'com_phocacart/svg-definitions.css', array('version' => 'auto', 'relative' => true), array('rel' => 'preload','as' => 'image', 'type' => 'image/svg+xml'));



        //$this->wa->registerAndUseStyle('com_phocacart.svg', 'svg-definitions.css', array('version' => 'auto', 'relative' => true), array('rel' => 'preload','as' => 'image', 'type' => 'image/svg+xml'));

       // $wa = $app->getDocument()->getWebAssetManager();
        //$a = $wa->getAsset('style', 'com_phocacart.svg');


        // Get path for the svg-definitions.svg - this can be path to media folder:
        // com_phocacart: media/com_phocacart/images/svg-definitions.svg
        // or override in template: media/templates/site/cassiopeia/images/com_phocacart/svg-definitions.svg
        //$path = HTMLHelper::image('com_phocacart/svg-definitions.svg', '', [], true, 1);





        // Bootstrap 3 Modal transition
        /*if ($this->p['theme'] == 'bs3') {
            //HTMLHelper::stylesheet( 'media/com_phocacart/bootstrap/css/bs_modal_transition.css');
            //HTMLHelper::_('stylesheet', 'media/com_phocacart/bootstrap/css/bs_modal_transition.css', array('version' => 'auto'));
            $this->wa->registerAndUseStyle('com_phocacart.bs_modal_transition', 'media/com_phocacart/bootstrap/css/bs_modal_transition.css' . $this->t['min'] . '.js', array('version' => 'auto'));
        }*/

    }

    /**
     * Returns the global PhocacartRenderMedia object, only creating it if it doesn't already exist.
     * @param string $name The name of the media
     * @return  PhocacartRenderMedia  The PhocacartRenderMedia object
     * @since   3.5
     */
    public static function getInstance($name = 'main') {
        if (empty(self::$instances[$name])) {
            self::$instances[$name] = new RenderMedia($name);
        }

        return self::$instances[$name];
    }

    public function loadBase() {

        if ($this->load) {
            if ($this->p['load_main_css'] == 1) {
                //HTMLHelper::stylesheet('media/com_phocacart/css/main.css');
                //HTMLHelper::_('stylesheet', 'media/com_phocacart/css/main.css', array('version' => 'auto'));

                $this->wa->registerAndUseStyle('com_phocacart.main', 'com_phocacart/main.css');// Because of ordering of CSS items (user.css from template should load as last)
                $bookingPluginEnabled = PluginHelper::isEnabled('system', 'phocacartbooking');
                $subscriptionPluginEnabled = PluginHelper::isEnabled('system', 'phocacartsubscription');

                if ($bookingPluginEnabled) {
                    $this->wa->registerAndUseStyle('com_phocacart.booking', 'com_phocacart/booking.css', ['version' => 'auto']);
                }

                if ($subscriptionPluginEnabled) {
                    $this->wa->registerAndUseStyle('com_phocacart.subscription', 'com_phocacart/subscription.css', ['version' => 'auto']);
                }

                if ($bookingPluginEnabled || $subscriptionPluginEnabled) {
                    $this->wa->registerAndUseStyle('com_phocacart.status-labels', 'com_phocacart/status-labels.css', ['version' => 'auto']);
                }
                //$this->wa->registerAndUseStyle('com_phocacart.main', 'media/com_phocacart/css/main.css');
            }

            //$this->loadBootstrap();

            if (Utils::isView('pos')) {
                //HTMLHelper::stylesheet('media/com_phocacart/css/pos.css');
                //HTMLHelper::_('stylesheet', 'media/com_phocacart/css/pos.css', array('version' => 'auto'));
                $this->wa->registerAndUseStyle('com_phocacart.pos', 'media/com_phocacart/css/pos.css', array('version' => 'auto'));

            }
        }
    }

    public function loadCheckoutStyles(bool $onePage = false): void
    {
        if (!$this->load || $this->p['load_main_css'] != 1) {
            return;
        }

        $this->wa->registerAndUseStyle('com_phocacart.checkout', 'com_phocacart/checkout.css', ['version' => 'auto']);
        if ($onePage) {
            $this->wa->registerAndUseStyle('com_phocacart.onepagecheckout', 'com_phocacart/onepagecheckout.css', ['version' => 'auto']);
        }
    }

    public function loadSpec() {
        // should be loaded as last because they overwrite base
        if ($this->p['load_spec_css'] != '') {
            //HTMLHelper::stylesheet('media/com_phocacart/css/spec/'.htmlspecialchars(strip_tags($this->p['load_spec_css'])).'.css');
           // HTMLHelper::_('stylesheet', 'media/com_phocacart/css/spec/' . htmlspecialchars(strip_tags($this->p['load_spec_css'])) . '.css', array('version' => 'auto'));
            $this->wa->registerAndUseStyle('com_phocacart.spec_css', 'media/com_phocacart/css/spec/' . htmlspecialchars(strip_tags($this->p['load_spec_css'])) . '.css', array('version' => 'auto'));
        }

        if ($this->p['load_rtl_css'] == 1) {
            //HTMLHelper::stylesheet('media/com_phocacart/css/spec/rtl.css');
            //HTMLHelper::_('stylesheet', 'media/com_phocacart/css/spec/rtl.css', array('version' => 'auto'));
            $this->wa->registerAndUseStyle('com_phocacart.rtl', 'media/com_phocacart/css/spec/rtl.css', array('version' => 'auto'));
        }
    }


    public function returnLazyLoad() {

        $loadLazyLoad = false;
        if ($this->p['lazy_load_category_items'] == 1 && ($this->view == 'category' || $this->view == 'items') && $this->load) {
            $loadLazyLoad = true;
        } else if ($this->p['lazy_load_categories'] == 1 && $this->view == 'categories') {
            $loadLazyLoad = true;
        }

        if ($loadLazyLoad) {
            $this->wa->registerAndUseScript('com_phocacart.phocalazyload', 'media/com_phocacart/js/phoca/phocalazyload.js', array('version' => 'auto'), array('defer' => true));
            $this->wa->registerAndUseScript('com_phocacart.lazyload', 'media/com_phocacart/js/lazyload/lazyload.min.js', array('version' => 'auto'), array('defer' => true), array('com_phocacart.phocalazyload'));
        }

        return '';
    }

    public function loadProductHover() {
        if ($this->p['fade_in_action_icons'] == 1 && $this->load) {
            if ($this->p['display_compare'] == 0 && $this->p['display_wishlist'] == 0 && $this->p['display_quickview'] == 0 && $this->p['display_addtocart_icon'] == 0) {
                return false;
            }
            //HTMLHelper::stylesheet('media/com_phocacart/css/main-product-hover.css');
            //HTMLHelper::_('stylesheet', 'media/com_phocacart/css/main-product-hover.css', array('version' => 'auto'));
            $this->wa->registerAndUseStyle('com_phocacart.main-product-hover', 'media/com_phocacart/css/main-product-hover.css', array('version' => 'auto'));
        }
    }

    public function loadPhocaMoveImage($load = 0) {
        if ($load == 1 && $this->load) {
            //HTMLHelper::stylesheet('media/com_phocacart/css/main-product-image-move.css' );
            //HTMLHelper::_('stylesheet', 'media/com_phocacart/css/main-product-image-move.css', array('version' => 'auto'));
            $this->wa->registerAndUseStyle('com_phocacart.main-product-image-move', 'media/com_phocacart/css/main-product-image-move.css', array('version' => 'auto'));
        }
    }

    public function loadBootstrap() {

        return false;
        /*if ($this->p['load_bootstrap'] == 1 && $this->load) {
            //HTMLHelper::stylesheet('media/com_phocacart/bootstrap/css/bootstrap.min.css' );
            //$this->document->addScript(Uri::root(true).'/media/com_phocacart/bootstrap/js/bootstrap.min.js');
            HTMLHelper::_('stylesheet', 'media/com_phocacart/bootstrap/css/bootstrap.min.css', array('version' => 'auto'));
            HTMLHelper::_('script', 'media/com_phocacart/bootstrap/js/bootstrap.min.js', array('version' => 'auto'), $this->scriptAtribute);
        } else if ($this->p['load_bootstrap'] == 2 && $this->load) {
            //HTMLHelper::stylesheet('media/com_phocacart/bootstrap/css/bootstrap4.min.css' );
            //$this->document->addScript(Uri::root(true).'/media/com_phocacart/bootstrap/js/bootstrap4.min.js');
            HTMLHelper::_('stylesheet', 'media/com_phocacart/bootstrap/css/bootstrap4.min.css', array('version' => 'auto'));
            HTMLHelper::_('script', 'media/com_phocacart/bootstrap/js/bootstrap4.min.js', array('version' => 'auto'), $this->scriptAtribute);
        }*/
    }

    public function loadWindowPopup() {
        if ($this->load) {
            //$this->document->addScript(Uri::root(true) . '/media/com_phocacart/js/phoca/j Query.phocawindowpopup'.$this->t['min'].'.js');
            //HTMLHelper::_('script', 'media/com_phocacart/js/phoca/j Query.phocawindowpopup' . $this->t['min'] . '.js', array('version' => 'auto'), $this->scriptAtribute);
            $this->wa->registerAndUseScript('com_phocacart.phocawindowpopup', 'media/com_phocacart/js/phoca/phocawindowpopup' . $this->t['min'] . '.js', array('version' => 'auto'), $this->scriptAtributeInline);
        }
    }

    public function loadChosen() {
        return false;
    }


    public function loadFileInput() {
        if ($this->load) {
            //$this->document->addScript(Uri::root(true) . '/media/com_phocacart/js/tower/tower-file-input.min.js');
            //HTMLHelper::stylesheet('media/com_phocacart/js/tower/tower-file-input.min.css');
            //HTMLHelper::_('stylesheet', 'media/com_phocacart/js/tower/tower-file-input.min.css', array('version' => 'auto'));
           // HTMLHelper::_('script', 'media/com_phocacart/js/tower/tower-file-input.min.js', array('version' => 'auto'), $this->scriptAtribute);

            $this->wa->registerAndUseStyle('com_phocacart.tower-file-input', 'media/com_phocacart/js/tower/tower-file-input.min.css', array('version' => 'auto'));
            $this->wa->registerAndUseScript('com_phocacart.tower-file-input', 'media/com_phocacart/js/tower/tower-file-input.min.js', array('version' => 'auto'), $this->scriptAtributeInline);
        }
    }


    public function loadTouchSpin($name, $icons, $load = true) {
        if ($this->p['quantity_input_spinner'] > 0 && $load && $this->load) {
            $this->wa->registerAndUseStyle('com_phocacart.quantityspinner', 'media/com_phocacart/js/quantityspinner/phocaquantityspinner.css', array('version' => 'auto'));
            $this->wa->registerAndUseScript('com_phocacart.quantityspinner', 'media/com_phocacart/js/quantityspinner/phocaquantityspinner.js', array('version' => 'auto'), ['defer' => true]);
            $this->document->addScriptOptions('phocaQuantitySpinner', [
                'name' => $name,
                'mode' => (int) $this->p['quantity_input_spinner'],
            ]);
            Text::script('COM_PHOCACART_QUANTITY_DECREASE');
            Text::script('COM_PHOCACART_QUANTITY_INCREASE');
        }
    }

    public function loadSwiper() {
        if ($this->load) {
            //HTMLHelper::stylesheet('media/com_phocacart/js/swiper/swiper.min.css');
            //$this->document->addScript(Uri::root(true) . '/media/com_phocacart/js/swiper/swiper.min.js');
            //HTMLHelper::_('stylesheet', 'media/com_phocacart/js/swiper/swiper.min.css', array('version' => 'auto'));
            //HTMLHelper::_('script', 'media/com_phocacart/js/swiper/swiper.min.js', array('version' => 'auto'), $this->scriptAtributeInline);

            //$this->wa->registerAndUseStyle('com_phocacart.swiper', 'media/com_phocacart/js/swiper/swiper.min.css', array('version' => 'auto'));
            //$this->wa->registerAndUseScript('com_phocacart.swiper', 'media/com_phocacart/js/swiper/swiper.min.js', array('version' => 'auto'), $this->scriptAtributeInline);
            $this->wa->registerAndUseStyle('com_phocacart.swiper', 'media/com_phocacart/js/swiper/swiper.min.css', array('version' => 'auto'));
            $this->wa->registerAndUseScript('com_phocacart.swiper', 'media/com_phocacart/js/swiper/swiper.min.js', array('version' => 'auto'), ['defer' => true]);
        }
    }

    public function loadAnimateCss() {
        if ($this->load) {
            //HTMLHelper::_('stylesheet', 'media/com_phocacart/css/animate/animate.min.css', array('version' => 'auto'));

            $this->wa->registerAndUseStyle('com_phocacart.animate', 'media/com_phocacart/css/animate/animate.min.css', array('version' => 'auto'));
        }
    }
    public function loadPhocaSwapImage() {
        if ($this->p['dynamic_change_image'] == 1 && $this->load) {
            //$this->document->addScript(Uri::root(true).'/media/com_phocacart/js/phoca/j Query.phocaswapimage'.$this->t['min'].'.js');
            //HTMLHelper::_('script', 'media/com_phocacart/js/phoca/j Query.phocaswapimage' . $this->t['min'] . '.js', array('version' => 'auto'), $this->scriptAtribute);

            $this->wa->registerAndUseScript('com_phocacart.phocaswapimage', 'media/com_phocacart/js/phoca/phocaswapimage' . $this->t['min'] . '.js', array('version' => 'auto'), $this->scriptAtributeInline);
        }
    }


    public function loadPhocaAttribute($load = 0) {
        if ($load == 1 && $this->load) {
            //$this->document->addScript(Uri::root(true).'/media/com_phocacart/js/phoca/j Query.phocaattribute'.$this->t['min'].'.js');
            //HTMLHelper::_('script', 'media/com_phocacart/js/base64/base64' . $this->t['min'] . '.js', array('version' => 'auto'), $this->scriptAtributeInline);
           // HTMLHelper::_('script', 'media/com_phocacart/js/phoca/j Query.phocaattribute' . $this->t['min'] . '.js', array('version' => 'auto'), $this->scriptAtributeInline);

            $this->wa->registerAndUseScript('com_phocacart.base64', 'media/com_phocacart/js/base64/base64' . $this->t['min'] . '.js', array('version' => 'auto'), $this->scriptAtributeInline);
            $this->wa->registerAndUseScript('com_phocacart.phocaattribute', 'media/com_phocacart/js/phoca/phocaattribute' . $this->t['min'] . '.js', array('version' => 'auto'), $this->scriptAtributeInline);
        }
    }

    public function loadPhocaAttributeRequired($load = 0) {
        if ($load == 1 && $this->load) {
            //$this->document->addScript(Uri::root(true).'/media/com_phocacart/js/phoca/j Query.phocaattributerequired'.$this->t['min'].'.js');
            //HTMLHelper::_('script', 'media/com_phocacart/js/phoca/j Query.phocaattributerequired' . $this->t['min'] . '.js', array('version' => 'auto'), $this->scriptAtribute);

            $this->wa->registerAndUseScript('com_phocacart.phocaattributerequired', 'media/com_phocacart/js/phoca/phocaattributerequired' . $this->t['min'] . '.js', array('version' => 'auto'), $this->scriptAtributeInline);
        }
    }

    public function loadRating() {
        if ($this->load) {
            $this->wa->registerAndUseStyle('com_phocacart.phocarating', 'media/com_phocacart/js/rating/phocarating.css', ['version' => 'auto']);
            $this->wa->registerAndUseScript('com_phocacart.phocarating', 'media/com_phocacart/js/rating/phocarating.js', ['version' => 'auto']);
        }
    }


    public function loadPriceSlider() {
        if ($this->load) {
			$this->wa->registerAndUseStyle('com_phocacart.price-slider', 'media/com_phocacart/js/slider/phocaslider.css', ['version' => 'auto']);
			$this->wa->registerAndUseScript('com_phocacart.price-slider', 'media/com_phocacart/js/slider/phocaslider.js', ['version' => 'auto']);
        }
    }

    public function loadJsTree($interactive = true) {
        if ($this->load) {
            $this->wa->registerAndUseStyle('com_phocacart.tree', 'media/com_phocacart/js/tree/phocatree.css', ['version' => 'auto']);
            if ($interactive) {
                $this->wa->registerAndUseScript('com_phocacart.tree', 'media/com_phocacart/js/tree/phocatree.js', ['version' => 'auto'], ['defer' => true]);
                Text::script('COM_PHOCACART_TREE_EXPAND');
                Text::script('COM_PHOCACART_TREE_COLLAPSE');
            }
        }
    }

    public function renderLightbox() {
        $this->wa->registerAndUseStyle('com_phocacart.lightbox', 'media/com_phocacart/js/lightbox/phocalightbox.css', array('version' => 'auto'));
        $this->wa->useScript('core');
        $this->wa->registerAndUseScript('com_phocacart.lightbox', 'media/com_phocacart/js/lightbox/phocalightbox.js', array('version' => 'auto'), $this->scriptAtributeInline);

        Text::script('COM_PHOCACART_CLOSE');
        Text::script('COM_PHOCACART_PREVIOUS');
        Text::script('COM_PHOCACART_NEXT');
    }

    public function renderChartJs() {
        $this->wa->registerAndUseScript('com_phocacart.chart', 'media/com_phocacart/js/chartjs/chart.umd.min.js', ['version' => 'auto'], $this->scriptAtributeInline);
    }

    public function loadBooking() {
        if ($this->load) {

            $phBookingStrings = [
                'COM_PHOCACART_BOOKING_NIGHT',
                'COM_PHOCACART_BOOKING_NIGHTS',
                'COM_PHOCACART_BOOKING_OCCUPIED',
                'COM_PHOCACART_BOOKING_PREV_MONTH',
                'COM_PHOCACART_BOOKING_NEXT_MONTH',
                'COM_PHOCACART_BOOKING_TODAY',
                'COM_PHOCACART_BOOKING_DEPARTURE',
                'COM_PHOCACART_BOOKING_ARRIVAL',
                'COM_PHOCACART_BOOKING_TURNOVER',
                'COM_PHOCACART_BOOKING_TURNOVER_DAY_DESC',
                'COM_PHOCACART_BOOKING_DATES',
                'COM_PHOCACART_BOOKING_CLEAR_SELECTED_DATES',
                'COM_PHOCACART_BOOKING_SELECTED_CHECKIN_DESELECT',
                'COM_PHOCACART_BOOKING_SELECTED_CHECKOUT_DESELECT',
                'COM_PHOCACART_BOOKING_RANGE_CONTAINS_BOOKED',
                'COM_PHOCACART_RESET',
                'COM_PHOCACART_GUEST',
                'COM_PHOCACART_ORDER_NR'
            ];

            $phCoreStrings = [
                'JANUARY', 'FEBRUARY', 'MARCH', 'APRIL', 'MAY', 'JUNE',
                'JULY', 'AUGUST', 'SEPTEMBER', 'OCTOBER', 'NOVEMBER', 'DECEMBER',
                'MONDAY', 'TUESDAY', 'WEDNESDAY', 'THURSDAY', 'FRIDAY', 'SATURDAY', 'SUNDAY',
                'MON', 'TUE', 'WED', 'THU', 'FRI', 'SAT', 'SUN',
            ];

            $this->wa->useScript('core');

            foreach (array_merge($phBookingStrings, $phCoreStrings) as $string) {
                Text::script($string);
            }


            $this->wa->registerAndUseScript('com_phocacart.booking', 'media/com_phocacart/js/phoca/phocacartbooking.js', array('version' => 'auto'), $this->scriptAtributeInline);
        }
    }
}

?>
