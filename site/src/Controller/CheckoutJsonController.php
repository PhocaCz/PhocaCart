<?php
/* @package Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license   http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license   http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */
namespace Phoca\Component\Phocacart\Site\Controller;



defined('_JEXEC') or die();
use Phoca\Component\Phocacart\Administrator\Access\AccessRights;
use Phoca\Component\Phocacart\Administrator\Attribute\Attribute;
use Phoca\Component\Phocacart\Administrator\Cart\Cart;
use Phoca\Component\Phocacart\Administrator\Cart\CartRendercart;
use Phoca\Component\Phocacart\Administrator\Cart\CartRendercheckout;
use Phoca\Component\Phocacart\Administrator\Discount\DiscountCart;
use Phoca\Component\Phocacart\Administrator\Discount\DiscountProduct;
use Phoca\Component\Phocacart\Administrator\Id\Id;
use Phoca\Component\Phocacart\Administrator\Image\Image;
use Phoca\Component\Phocacart\Administrator\Price\Price;
use Phoca\Component\Phocacart\Administrator\Product\Product;
use Phoca\Component\Phocacart\Administrator\Region\Region;
use Phoca\Component\Phocacart\Administrator\Render\RenderFront;
use Phoca\Component\Phocacart\Administrator\Render\RenderStyle;
use Phoca\Component\Phocacart\Administrator\Route\Route as PhocaRoute;
use Phoca\Component\Phocacart\Administrator\Stock\Stock;
use Phoca\Component\Phocacart\Administrator\Utils\Utils;
use Phoca\Component\Phocacart\Administrator\User\UserGuestuser;
use Phoca\Component\Phocacart\Administrator\User\User as PhocaUser;
use Phoca\Component\Phocacart\Site\Service\CheckoutActionService;
use Phoca\Component\Phocacart\Site\Service\CheckoutStateService;
use Joomla\CMS\MVC\Controller\FormController;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Factory;
use Joomla\CMS\Layout\FileLayout;
use Joomla\CMS\Helper\ModuleHelper;
use Joomla\Registry\Registry;
use Joomla\CMS\Router\Route;

class CheckoutJsonController extends FormController
{
    private array $opcState = [];

    private function isOpcRequestValid(): bool
    {
        return Session::checkToken('request')
            && (int) Utils::getComponentParameters()->get('checkout_layout_mode', 0) === 1;
    }

    private function getSelectedMethodId(string $name): int
    {
        $selected = $this->input->get($name, 0, 'raw');
        if (is_array($selected)) {
            $selected = reset($selected);
        }

        return max(0, (int) $selected);
    }

    private function renderOpcSections(array $sectionNames): array
    {
        $view = $this->getView('checkout', 'html');
        if (!$view) {
            return [];
        }

        $view->setDocument($this->app->getDocument());

        $model = $this->getModel('checkout');
        if ($model) {
            $view->setModel($model, true);
        }

        ob_start();
        $view->display();
        $html = ob_get_clean();
        $this->opcState = $view->getOpcState();
        if (!class_exists(\DOMDocument::class) || $html === '') {
            return [];
        }

        $previousState = libxml_use_internal_errors(true);
        $document = new \DOMDocument('1.0', 'UTF-8');
        $document->loadHTML('<?xml encoding="UTF-8">' . $html);
        libxml_clear_errors();
        libxml_use_internal_errors($previousState);

        $sections = [];
        $xpath = new \DOMXPath($document);
        foreach ($sectionNames as $sectionName) {
            $nodes = $xpath->query('//*[@data-ph-opc-section="' . htmlspecialchars($sectionName, ENT_QUOTES, 'UTF-8') . '"]');
            if ($nodes && $nodes->length > 0) {
                $sections[$sectionName] = $document->saveHTML($nodes->item(0));
            }
        }

        return $sections;
    }

    private function renderOpcCartModule(): array
    {
        $module = ModuleHelper::getModule('phocacart_cart');
        $cart = new CartRendercart();
        if ($module && !empty($module->params)) {
            $moduleParams = new Registry($module->params);
            $cart->params['display_image'] = $moduleParams->get('display_image', 0);
            $cart->params['display_checkout_link'] = $moduleParams->get('display_checkout_link', 1);
            $cart->params['display_product_tax_info'] = $moduleParams->get('display_product_tax_info', 1);
        }
        $cart->setFullItems();
        $cart->roundTotalAmount();

        $total = '';
        $totalRows = $cart->getCartTotalItems();
        if (!empty($totalRows)) {
            $total = (new FileLayout('cart_total', null, ['component' => 'com_phocacart']))->render([
                's' => RenderStyle::getStyles(),
                'total' => $totalRows,
            ]);
        }

        return [
            'item' => $cart->render(),
            'count' => $cart->getCartCountItems(),
            'total' => $total,
        ];
    }

    /**
     * Send an OPC JSON response. A future order result can add a server-generated
     * redirect to the existing payment or information route to preserve full-page gateway flows.
     *
     * @param array{
     *     status?: int,
     *     sections?: array,
     *     cartModule?: array,
     *     state?: array,
     *     messages?: array,
     *     fieldErrors?: array,
     *     redirect?: string
     * } $response
     */
    private function sendOpcResponse(array $response): void
    {
        $response['state'] = array_merge($this->opcState, $response['state'] ?? []);
        $response['token'] = Session::getFormToken();
        echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        Factory::getApplication()->close();
    }

    private function sendOpcMutationResult(string $action, array $result): void
    {
        $sections = (new CheckoutStateService())->getOpcAffectedSections($action);
        $this->sendOpcResponse([
            'status' => !empty($result['success']) ? 1 : 0,
            'sections' => $this->renderOpcSections($sections),
            'cartModule' => $this->renderOpcCartModule(),
            'state' => [],
            'fieldErrors' => $result['fieldErrors'] ?? [],
            'messages' => $result['messages'] ?? [],
        ]);
    }

    public function opclogin(): void
    {
        if (!$this->isOpcRequestValid()) {
            $this->sendOpcResponse(['status' => 0, 'messages' => [['type' => 'error', 'text' => Text::_('JINVALID_TOKEN')]]]);
            return;
        }

        if ((int) Utils::getComponentParameters()->get('opc_ajax_login', 0) !== 1) {
            $this->sendOpcResponse(['status' => 0, 'messages' => [['type' => 'error', 'text' => Text::_('JERROR_ALERTNOAUTHOR')]]]);
            return;
        }

        $app = Factory::getApplication();
        $returnUrl = Route::_(PhocaRoute::getCheckoutRoute(), false);
        $app->setUserState('users.login.form.return', $returnUrl);

        $options = [
            'remember' => $this->input->getBool('remember', false),
            'return' => $returnUrl,
        ];
        $credentials = [
            'username' => $this->input->get('username', '', 'username'),
            'password' => $this->input->get('password', '', 'raw'),
            'secretkey' => $this->input->get('secretkey', '', 'raw'),
        ];

        $queuedMessageCount = count($app->getMessageQueue());
        $loggedIn = $app->login($credentials, $options) === true;
        $messages = [];

        if ($loggedIn) {
            if ($options['remember']) {
                $app->setUserState('rememberLogin', true);
            }
            $app->setUserState('users.login.form.data', []);
            UserGuestuser::cancelGuestUser();
        } else {
            foreach (array_slice($app->getMessageQueue(), $queuedMessageCount) as $queuedMessage) {
                $messages[] = [
                    'type' => in_array($queuedMessage['type'] ?? '', ['error', 'warning'], true) ? $queuedMessage['type'] : 'message',
                    'text' => (string) ($queuedMessage['message'] ?? ''),
                ];
            }
            if ($messages === []) {
                $messages[] = ['type' => 'error', 'text' => Text::_('JGLOBAL_AUTH_INVALID_PASS')];
            }
            $app->setUserState('users.login.form.data', [
                'username' => '',
                'password' => '',
                'secretkey' => '',
                'remember' => (int) $options['remember'],
            ]);
        }

        $this->sendOpcResponse([
            'status' => $loggedIn ? 1 : 0,
            'sections' => $this->renderOpcSections((new CheckoutStateService())->getOpcAffectedSections('login')),
            'cartModule' => $this->renderOpcCartModule(),
            'messages' => $messages,
        ]);
    }

    public function opcsetguest(): void
    {
        if (!$this->isOpcRequestValid()) {
            $this->sendOpcResponse(['status' => 0, 'messages' => [['type' => 'error', 'text' => Text::_('JINVALID_TOKEN')]]]);
            return;
        }

        $guestValue = $this->input->get('guest', null, 'int');
        if ($guestValue === null) {
            $guestValue = $this->input->get('id', 0, 'int');
        }
        $guest = $guestValue === 1;
        if ($guest) {
            $cart = new Cart();
            $cart->setFullItems();
            if ($cart->hasSubscriptionProduct()) {
                $this->sendOpcResponse([
                    'status' => 0,
                    'sections' => $this->renderOpcSections((new CheckoutStateService())->getOpcAffectedSections('guest')),
                    'cartModule' => $this->renderOpcCartModule(),
                    'state' => ['guest' => UserGuestuser::getGuestUser() ? 1 : 0],
                    'messages' => [['type' => 'error', 'text' => Text::_('COM_PHOCACART_ERROR_GUEST_CHECKOUT_NOT_ALLOWED_SUBSCRIPTION')]],
                ]);
                return;
            }
        }
        $set = UserGuestuser::setGuestUser($guest);
        $sections = (new CheckoutStateService())->getOpcAffectedSections('guest');
        $this->sendOpcResponse([
            'status' => $set ? 1 : 0,
            'sections' => $this->renderOpcSections($sections),
            'cartModule' => $this->renderOpcCartModule(),
            'state' => ['guest' => UserGuestuser::getGuestUser() ? 1 : 0],
            'messages' => [[
                'type' => $set ? 'message' : 'error',
                'text' => Text::_($set
                    ? ($guest ? 'COM_PHOCACART_YOU_PROCEEDING_GUEST_CHECKOUT' : 'COM_PHOCACART_GUEST_CHECKOUT_CANCELED')
                    : ($guest ? 'COM_PHOCACART_ERROR_DURING_PROCEEDING_GUESTBOOK_CHECKOUT' : 'COM_PHOCACART_ERROR_DURING_CANCELING_GUESTBOOK_CHECKOUT')),
            ]],
        ]);
    }

    public function opcupdatecart(): void
    {
        if (!$this->isOpcRequestValid()) {
            $this->sendOpcResponse(['status' => 0, 'messages' => [['type' => 'error', 'text' => Text::_('JINVALID_TOKEN')]]]);
            return;
        }

        $idKey = $this->input->get('idkey', '', 'string');
        $quantity = $this->input->get('quantity', 0, 'int');
        if ($idKey === '') {
            $this->sendOpcResponse(['status' => 0, 'messages' => [['type' => 'error', 'text' => Text::_('COM_PHOCACART_ERROR_DATA_NOT_STORED')]]]);
            return;
        }

        $cart = new CartRendercheckout();
        $updated = $cart->updateItemsFromCheckout($idKey, $quantity);
        if (!$updated) {
            $this->sendOpcResponse(['status' => 0, 'messages' => [['type' => 'error', 'text' => Text::_('COM_PHOCACART_ERROR_PRODUCT_QUANTITY_NOT_UPDATED')]]]);
            return;
        }

        $cart->setFullItems();
        $cart->roundTotalAmount();
        if ($cart->getCartCountItems() < 1) {
            $sections = (new CheckoutStateService())->getOpcAffectedSections('cart');
            $this->sendOpcResponse([
                'status' => 1,
                'sections' => $this->renderOpcSections($sections),
                'cartModule' => $this->renderOpcCartModule(),
                'state' => ['cartempty' => 1],
                'messages' => [],
            ]);
            return;
        }

        $sections = (new CheckoutStateService())->getOpcAffectedSections('cart');
        $this->sendOpcResponse([
            'status' => 1,
            'sections' => $this->renderOpcSections($sections),
            'cartModule' => $this->renderOpcCartModule(),
            'state' => ['cartempty' => 0],
            'messages' => [],
        ]);
    }

    public function opcsaveaddress(): void
    {
        if (!$this->isOpcRequestValid()) {
            $this->sendOpcResponse(['status' => 0, 'messages' => [['type' => 'error', 'text' => Text::_('JINVALID_TOKEN')]]]);
            return;
        }

        $result = (new CheckoutActionService())->saveAddress(
            $this->getModel('checkout'),
            $this->input->get('jform', [], 'array'),
            (bool) UserGuestuser::getGuestUser(),
            Utils::getComponentParameters()->get('delivery_billing_same_enabled', 0) == -1
                ? false
                : $this->input->get('phcheckoutbsas', false, 'bool')
        );

        if (!$result['success']) {
            $this->sendOpcResponse([
                'status' => 0,
                'fieldErrors' => $result['fieldErrors'] ?? [],
                'messages' => $result['messages'] ?? [],
                'sections' => $this->renderOpcSections((new CheckoutStateService())->getOpcAffectedSections('address')),
                'cartModule' => $this->renderOpcCartModule(),
                'state' => [],
            ]);
            return;
        }

        $this->sendOpcResponse([
            'status' => 1,
            'sections' => $this->renderOpcSections((new CheckoutStateService())->getOpcAffectedSections('address')),
            'cartModule' => $this->renderOpcCartModule(),
            'state' => [],
            'messages' => $result['messages'],
        ]);
    }

    public function opcsaveshipping(): void
    {
        if (!$this->isOpcRequestValid()) {
            $this->sendOpcResponse(['status' => 0, 'messages' => [['type' => 'error', 'text' => Text::_('JINVALID_TOKEN')]]]);
            return;
        }

        $shippingId = $this->getSelectedMethodId('phshippingopt');
        $allParams = $this->input->get('phshippingmethodfield', [], 'array');
        $shippingParams = isset($allParams[$shippingId]) && is_array($allParams[$shippingId]) ? $allParams[$shippingId] : [];
        $result = (new CheckoutActionService())->saveShippingSelection(
            $this->getModel('checkout'),
            (bool) UserGuestuser::getGuestUser(),
            $shippingId,
            $shippingParams
        );

        $this->sendOpcMutationResult('shipping', $result);
    }

    public function opcsavepayment(): void
    {
        if (!$this->isOpcRequestValid()) {
            $this->sendOpcResponse(['status' => 0, 'messages' => [['type' => 'error', 'text' => Text::_('JINVALID_TOKEN')]]]);
            return;
        }

        $paymentId = $this->getSelectedMethodId('phpaymentopt');
        $allParams = $this->input->get('phpaymentmethodfield', [], 'array');
        $paymentParams = isset($allParams[$paymentId]) && is_array($allParams[$paymentId]) ? $allParams[$paymentId] : [];
        $posted = $this->input->getArray();
        $couponCode = array_key_exists('phcoupon', $posted) ? $this->input->get('phcoupon', '', 'string') : null;
        $rewardPoints = array_key_exists('phreward', $posted) ? $this->input->get('phreward', -1, 'int') : null;
        $result = (new CheckoutActionService())->savePaymentSelection(
            $this->getModel('checkout'),
            $paymentId,
            $paymentParams,
            (bool) UserGuestuser::getGuestUser(),
            (int) PhocaUser::getUser()->id,
            $couponCode,
            $rewardPoints
        );

        $this->sendOpcMutationResult('payment', $result);
    }

    public function opcsavecoupon(): void
    {
        if (!$this->isOpcRequestValid()) {
            $this->sendOpcResponse(['status' => 0, 'messages' => [['type' => 'error', 'text' => Text::_('JINVALID_TOKEN')]]]);
            return;
        }

        $params = Factory::getApplication()->getParams();
        $result = (new CheckoutActionService())->saveCouponCode(
            $this->getModel('checkout'),
            $this->input->get('phcoupon', '', 'string'),
            (bool) UserGuestuser::getGuestUser(),
            (int) PhocaUser::getUser()->id,
            (int) $params->get('guest_checkout', 0),
            (int) $params->get('enable_coupons', 2)
        );

        $this->sendOpcMutationResult('coupon', $result);
    }

    public function opcsaverewardpoints(): void
    {
        if (!$this->isOpcRequestValid()) {
            $this->sendOpcResponse(['status' => 0, 'messages' => [['type' => 'error', 'text' => Text::_('JINVALID_TOKEN')]]]);
            return;
        }

        $result = (new CheckoutActionService())->saveRewardPoints(
            $this->getModel('checkout'),
            $this->input->get('phreward', 0, 'int'),
            (bool) UserGuestuser::getGuestUser()
        );

        $this->sendOpcMutationResult('rewardpoints', $result);
    }

    // Set Region
    public function setregion() {

        $layoutAl 	= new FileLayout('alert', null, array('component' => 'com_phocacart'));

        if (!Session::checkToken('request')) {
            $response = array(
                'status' => '0',
                'error' => $layoutAl->render(array('type' => 'error', 'text' => Text::_('JINVALID_TOKEN'), 'json' => 1)));
            echo json_encode($response);
            exit;
        }

        /** @var CMSWebApplicationInterface $app */
$app = Factory::getApplication();
        $id  = $app->getInput()->get('countryid', 0, 'int');

        //$model = $this->getModel('checkout');
        //$options = $model->getRegions($id);
        $options = Region::getRegionsByCountry($id);
        $o       = '';
        if (!empty($options)) {

            $o .= '<option value="">-&nbsp;' . Text::_('COM_PHOCACART_SELECT_REGION') . '&nbsp;-</option>';
            foreach ($options as $k => $v) {
                $o .= '<option value="' . $v->id . '">' . $v->title . '</option>';
            }
        }
        $response = array(
            'status' => '1',
            'content' => $o);
        echo json_encode($response);
        exit;

    }

    // Change Data Box
    // a) Price Box
    // b) Stock Box
    // c) ID Box (SKU, EAN, ...)

	// We use common "data" for different parts (price box, stock box, id box) so we need replace -data- class to specific for each case
	// e.g. -data- ==> -price-, -data- ==> -stock-, ... (not used in JS but it can be used there)

    function changedatabox($tpl = null) {

        if (!Session::checkToken('request')) {
            $response = array(
                'status' => '0',
                'error' => '<span class="ph-result-txt ph-error-txt">' . Text::_('JINVALID_TOKEN') . '</span>');
            echo json_encode($response);
            return;
        }

        $paramsC              = Utils::getComponentParameters();
        $dynamic_change_price = $paramsC->get('dynamic_change_price', 0);
        $dynamic_change_stock = $paramsC->get('dynamic_change_stock', 0);
        $dynamic_change_id    = $paramsC->get('dynamic_change_id', 0);
        $dynamic_change_image   = $paramsC->get('dynamic_change_image', 0);

        $hide_add_to_cart_stock   = $paramsC->get('hide_add_to_cart_stock', 0);
        $hide_add_to_cart_zero_price   = $paramsC->get('hide_add_to_cart_zero_price', 0);



        $app       = Factory::getApplication();
        $s         = RenderStyle::getStyles();
        $attribute = $app->getInput()->get('attribute', '', 'array');
        $id        = $app->getInput()->get('id', 0, 'int');
        $class     = $app->getInput()->get('class', '', 'string');
        $typeView  = $app->getInput()->get('typeview', '', 'string');

        $oA = [];

        // Sanitanize data and do the same level for all attributes:
        $aA = Attribute::sanitizeAttributeArray($attribute);



        if ((int)$id > 0) {

            $price = new Price();
            $item  = Product::getProduct((int)$id);// We don't need catid
            //$priceO = [];

            if (!empty($item)) {

                // ==================
                // PRICE
                $priceP = $price->getPriceItems($item->price, $item->taxid, $item->taxrate, $item->taxcalculationtype, $item->taxtitle, 0, '', 1, 1, $item->group_price, $item->taxhide);
                $price->getPriceItemsChangedByAttributes($priceP, $aA, $price, $item, 1);


                $price->correctMinusPrice($priceP);


                if ($dynamic_change_price == 1) {


                    $d               = [];
                    $d['type']       = $item->type;
                    $d['s']          = $s;
                    $d['class']      = str_replace('-data-', '-price-', $class);// change common "data" class to specific one
                    $d['zero_price'] = 1;// Apply zero price if possible
                    // Original Price
                    $d['priceitemsorig']['bruttoformat'] = '';
                    if (isset($item->price_original) && $item->price_original != '' && (int)$item->price_original > 0) {
                        $d['priceitemsorig']['bruttoformat'] = $price->getPriceFormat($item->price_original);
                    }

                    $d['priceitems'] = $priceP;
                    $d['product_id'] = (int)$item->id;
                    $d['typeview']   = $typeView;


                    // Display discount price
                    // Move standard prices to new variable (product price -> product discount)
                    $d['priceitemsdiscount'] = $d['priceitems'];
                    $d['discount']           = DiscountProduct::getProductDiscountPrice($item->id, $d['priceitemsdiscount']);

                    // Display cart discount (global discount) in product views - under specific conditions only
                    // Move product discount prices to new variable (product price -> product discount -> product discount cart)
                    $d['priceitemsdiscountcart'] = $d['priceitemsdiscount'];
                    $d['discountcart']           = DiscountCart::getCartDiscountPriceForProduct($item->id, $item->catid, $d['priceitemsdiscountcart']);

                    // Render the layout
                    $layoutP     = new FileLayout('product_price', null, array('component' => 'com_phocacart'));

                    $oA['price'] = $layoutP->render($d);
                    $oA['priceitems'] = $d['priceitems'];
                }


                // ==================
                // STOCK
                $stockStatus = [];
                $stock       = Stock::getStockItemsChangedByAttributes($stockStatus, $aA, $item, 1);

                if ($dynamic_change_stock == 1) {


                    $o = '';
                    if ($stockStatus['stock_status'] || $stockStatus['stock_count'] !== false) {
                        $layoutS                  = new FileLayout('product_stock', null, array('component' => 'com_phocacart'));
                        $d                        = [];
                        $d['s']                   = $s;
                        $d['class']               = str_replace('-data-', '-stock-', $class);// change common "data" class to specific one
                        $d['product_id']          = (int)$id;
                        $d['typeview']            = $typeView;
                        $d['stock_status_class']	= isset($stockStatus['stock_status_class']) ? $stockStatus['stock_status_class'] : '';
                        $d['stock_status_output'] = Stock::getStockStatusOutput($stockStatus);
                        $d['ajax']                 = 1;

                        $oA['stock'] = $layoutS->render($d);

                        //$stock						= (int)$stockStatus['stock_count'];// return stock anyway to enable disable add to cart button if set
                    }
                    $oA['stockvalue'] = (int)$stock;
                }

                // ==================
                // ID (EAN, SKU, ...)
                if ($dynamic_change_id == 1) {
                    $id = new Id();
                    $id->getIdItemsChangedByAttributes($item, $aA, 1);

                    $d               = [];
                    $d['type']       = $item->type;
                    $d['s']          = $s;
                    $d['class']      = str_replace('-data-', '-id-', $class);// change common "data" class to specific one
                    $d['x']          = $item;
                    $d['product_id'] = (int)$item->id;
                    $d['typeview']   = $typeView;

                    // Render the layout
                    $layoutID = new FileLayout('product_id', null, array('component' => 'com_phocacart'));
                    $oA['id'] = $layoutID->render($d);
                }

                // ================
                // IMAGE - only works for Advanced Stock Management because each combination has own image
                //       - does not work for standard attributes and options because one product can have more attributes - then there is no rule which image to display
                if ($dynamic_change_image == 2) {

                    $params = [];
                    $params['typeview'] = $typeView;

                    Image::getImageItemsChangedByAttributes($item, $aA, $params, 1);
                    $oA['image'] = $item->image;

                }


                // Should add to cart be displayed
                $oA['hideaddtocart'] = 1;
                $rights				= new AccessRights();

                $priceA = isset($priceP['brutto']) ? $priceP['brutto'] : 0;


                if($rights->canDisplayAddtocartAdvanced($item) && $rights->canDisplayAddtocartPrice($item, $priceA)  && $rights->canDisplayAddtocartStock($item, $stock)) {
		            $oA['hideaddtocart'] = 0;
                }

                $response = array(
                    'status' => '1',
                    'item' => $oA);
                echo json_encode($response);
                return;
            }
        }

        $response = array(
            'status' => '0',
            'items' => '');
        echo json_encode($response);
        return;


    }

    /*
    // Change pricebox
    function changepricebox($tpl = null) {

        if (!Session::checkToken('request')) {
            $response = array(
                'status' => '0',
                'error' => '<span class="ph-result-txt ph-error-txt">' . Text::_('JINVALID_TOKEN') . '</span>');
            echo json_encode($response);
            return;
        }


        $app       = Factory::getApplication();
        $s         = RenderStyle::getStyles();
        $attribute = $app->getInput()->get('attribute', '', 'array');
        $id        = $app->getInput()->get('id', 0, 'int');
        $class     = $app->getInput()->get('class', '', 'string');
        $typeView  = $app->getInput()->get('typeview', '', 'string');

        // Sanitanize data and do the same level for all attributes:
        $aA = Attribute::sanitizeAttributeArray($attribute);




        if ((int)$id > 0) {
            $price = new Price();
            $item  = Product::getProduct((int)$id);// We don't need catid
            //$priceO = [];

            if (!empty($item)) {

                $priceP = $price->getPriceItems($item->price, $item->taxid, $item->taxrate, $item->taxcalculationtype, $item->taxtitle, 0, '', 1, 1, $item->group_price);

                $price->getPriceItemsChangedByAttributes($priceP, $aA, $price, $item, 1);


                $d               = [];
                $d['type']       = $item->type;
                $d['s']          = $s;
                $d['class']      = $class;
                $d['zero_price'] = 1;// Apply zero price if possible
                // Original Price
                $d['priceitemsorig']['bruttoformat'] = '';
                if (isset($item->price_original) && $item->price_original != '' && (int)$item->price_original > 0) {
                    $d['priceitemsorig']['bruttoformat'] = $price->getPriceFormat($item->price_original);
                }

                $d['priceitems'] = $priceP;
                $d['product_id'] = (int)$item->id;
                $d['typeview']   = $typeView;


                // Display discount price
                // Move standard prices to new variable (product price -> product discount)
                $d['priceitemsdiscount'] = $d['priceitems'];
                $d['discount']           = DiscountProduct::getProductDiscountPrice($item->id, $d['priceitemsdiscount']);

                // Display cart discount (global discount) in product views - under specific conditions only
                // Move product discount prices to new variable (product price -> product discount -> product discount cart)
                $d['priceitemsdiscountcart'] = $d['priceitemsdiscount'];
                $d['discountcart']           = DiscountCart::getCartDiscountPriceForProduct($item->id, $item->catid, $d['priceitemsdiscountcart']);

                // Render the layout
                $layoutP = new FileLayout('product_price', null, array('component' => 'com_phocacart'));
                //ob_start();
                $o = $layoutP->render($d);
                //$o = ob_get_contents();
                //ob_end_clean();


                $response = array(
                    'status' => '1',
                    'item' => $o);
                echo json_encode($response);
                return;
            }
        }

        $response = array(
            'status' => '0',
            'items' => '');
        echo json_encode($response);
        return;


    }

    // Change idbox (SKU, EAN, ...)
    function changeidbox($tpl = null) {

        if (!Session::checkToken('request')) {
            $response = array(
                'status' => '0',
                'error' => '<span class="ph-result-txt ph-error-txt">' . Text::_('JINVALID_TOKEN') . '</span>');
            echo json_encode($response);
            return;
        }


        $app       = Factory::getApplication();
        $s         = RenderStyle::getStyles();
        $attribute = $app->getInput()->get('attribute', '', 'array');
        $id        = $app->getInput()->get('id', 0, 'int');
        $class     = $app->getInput()->get('class', '', 'string');
        $typeView  = $app->getInput()->get('typeview', '', 'string');

        // Sanitanize data and do the same level for all attributes:
        $aA = Attribute::sanitizeAttributeArray($attribute);

        if ((int)$id > 0) {
            $item = Product::getProduct((int)$id);// We don't need catid
            if (!empty($item)) {

                $id = new Id();
                $id->getIdItemsChangedByAttributes($item, $aA, 1);

                $d               = [];
                $d['type']       = $item->type;
                $d['s']          = $s;
                $d['class']      = $class;
                $d['x']          = $item;
                $d['product_id'] = (int)$item->id;
                $d['typeview']   = $typeView;

                // Render the layout
                $layoutID = new FileLayout('product_id', null, array('component' => 'com_phocacart'));
                //ob_start();
                $o = $layoutID->render($d);
                //$o = ob_get_contents();
                //ob_end_clean();

                $response = array(
                    'status' => '1',
                    'item' => $o);
                echo json_encode($response);
                return;
            }
        }

        $response = array(
            'status' => '0',
            'items' => '');
        echo json_encode($response);
        return;

    }

    // Change stockbox
    function changestockbox($tpl = null) {


        if (!Session::checkToken('request')) {
            $response = array(
                'status' => '0',
                'error' => '<span class="ph-result-txt ph-error-txt">' . Text::_('JINVALID_TOKEN') . '</span>');
            echo json_encode($response);
            return;
        }

        $app       = Factory::getApplication();
        $s         = RenderStyle::getStyles();
        $attribute = $app->getInput()->get('attribute', '', 'array');
        $id        = $app->getInput()->get('id', 0, 'int');
        $class     = $app->getInput()->get('class', '', 'string');
        $typeView  = $app->getInput()->get('typeview', '', 'string');

        // Sanitanize data and do the same level for all attributes:
        $aA = Attribute::sanitizeAttributeArray($attribute);


        if ((int)$id > 0) {

            $item = Product::getProduct((int)$id);// We don't need catid

            $stockStatus = [];
            $stock       = Stock::getStockItemsChangedByAttributes($stockStatus, $aA, $item, 1);

            $o = '';
            if ($stockStatus['stock_status'] || $stockStatus['stock_count'] !== false) {
                $layoutS                  = new FileLayout('product_stock', null, array('component' => 'com_phocacart'));
                $d                        = [];
                $d['s']                   = $s;
                $d['class']               = $class;
                $d['product_id']          = (int)$id;
                $d['typeview']            = $typeView;
                $d['stock_status_class']	= isset($stockStatus['stock_status_class']) ? $stockStatus['stock_status_class'] : '';
                $d['stock_status_output'] = Stock::getStockStatusOutput($stockStatus);

                $o = $layoutS->render($d);

                //$stock						= (int)$stockStatus['stock_count'];// return stock anyway to enable disable add to cart button if set
            }


            $response = array(
                'status' => '1',
                'stock' => (int)$stock,
                'item' => $o);
            echo json_encode($response);
            return;
        }


        $response = array(
            'status' => '0',
            'items' => '');
        echo json_encode($response);
        return;

    }*/

    // Add item to cart
    function add($tpl = null) {


        if (!Session::checkToken('request')) {
            $response = array(
                'status' => '0',
                'error' => '<span class="ph-result-txt ph-error-txt">' . Text::_('JINVALID_TOKEN') . '</span>');
            echo json_encode($response);
            return;
        }


        $app                  = Factory::getApplication();
        $s                    = RenderStyle::getStyles();
        $item                 = [];
        $item['id']           = $this->input->get('id', 0, 'int');
        $item['catid']        = $this->input->get('catid', 0, 'int');
        $item['quantity']     = $this->input->get('quantity', 0, 'int');
        $item['return']       = $this->input->get('return', '', 'string');
        $item['attribute']    = $this->input->get('attribute', array(), 'array');
        $item['checkoutview'] = $this->input->get('checkoutview', 0, 'int');
        $item['booking_date_start'] = $this->input->get('booking_date_start', '', 'string');
        $item['booking_date_end']   = $this->input->get('booking_date_end', '', 'string');
        $item['booking_time_start'] = $this->input->get('booking_time_start', '', 'string');
        $item['booking_time_end']   = $this->input->get('booking_time_end', '', 'string');
        $item['booking_slot_id']    = $this->input->get('booking_slot_id', 0, 'int');
        $item['booking_mode']       = $this->input->get('booking_mode', 0, 'int');

        if ((int)$item['id'] > 0) {

            $itemP = Product::getProduct((int)$item['id'], $item['catid']);

            if (!empty($itemP)) {

                // Price (don't display add to cart when price is zero)
                $price  = new Price();
                $priceP = $price->getPriceItems($itemP->price, $itemP->taxid, $itemP->taxrate, $itemP->taxcalculationtype, $itemP->taxtitle, 0, '', 1, 1, $itemP->group_price, $itemP->taxhide);
                $aA     = Attribute::sanitizeAttributeArray($item['attribute']);
                $price->getPriceItemsChangedByAttributes($priceP, $aA, $price, $itemP, 1);
                $price->correctMinusPrice($priceP);
                $priceA = isset($priceP['brutto']) ? $priceP['brutto'] : 0;

                // Stock (don't display add to cart when stock is zero)
                $stockStatus = [];
                $stock       = Stock::getStockItemsChangedByAttributes($stockStatus, $aA, $itemP, 1);

                $rights                             = new AccessRights();
                $r                                  = [];
                $r['can_display_addtocart']         = $rights->canDisplayAddtocartAdvanced($itemP);
                $r['can_display_addtocart_price']   = $rights->canDisplayAddtocartPrice($itemP, $priceA);
                $r['can_display_addtocart_stock']   = $rights->canDisplayAddtocartStock($itemP, $stock);

                $canDisplay = 1;
                if (!$r['can_display_addtocart']) {
                    $app->enqueueMessage(Text::_('COM_PHOCACART_ERROR_NOT_ALLOWED_TO_ADD_PRODUCTS_TO_SHOPPING_CART'), 'error');
                    $canDisplay = 0;
                }

                if (!$r['can_display_addtocart_price']) {
                    $app->enqueueMessage(Text::_('COM_PHOCACART_ERROR_NOT_ALLOWED_TO_ADD_PRODUCTS_TO_SHOPPING_CART'), 'error');
                    $app->enqueueMessage(Text::_('COM_PHOCACART_PRICE_IS_ZERO'), 'error');
                    $canDisplay = 0;
                }

                if (!$r['can_display_addtocart_stock']) {
                    $app->enqueueMessage(Text::_('COM_PHOCACART_ERROR_NOT_ALLOWED_TO_ADD_PRODUCTS_TO_SHOPPING_CART'), 'error');
                    $app->enqueueMessage(Text::_('COM_PHOCACART_STOCK_IS_EMPTY'), 'error');
                    $canDisplay = 0;
                }

                if ($canDisplay == 0) {
                    $d             = [];
                    $d['s']        = $s;
                    $d['info_msg'] = RenderFront::renderMessageQueue();
                    $layoutPE      = new FileLayout('popup_error', null, array('component' => 'com_phocacart'));
                    $oE            = $layoutPE->render($d);
                    $response      = array(
                        'status' => '0',
                        'popup' => $oE,
                        'error' => $d['info_msg']);
                    echo json_encode($response);
                    return;
                }

                $cart = new CartRendercart();// is subclass of Cart, so we can use only subclass

                // Get Phoca Cart Cart Module Parameters
                $module                                = ModuleHelper::getModule('mod_phocacart_cart');
                $paramsM                               = new Registry($module->params);
                $cart->params['display_image']         = $paramsM->get('display_image', 0);
                $cart->params['display_checkout_link'] = $paramsM->get('display_checkout_link', 1);
                $cart->params['display_product_tax_info'] = $paramsM->get('display_product_tax_info', 0);

                $booking = [];
                if (!empty($item['booking_date_start']) || !empty($item['booking_slot_id'])) {
                    $booking = [
                        'booking_date_start' => $item['booking_date_start'],
                        'booking_date_end'   => !empty($item['booking_date_end']) ? $item['booking_date_end'] : $item['booking_date_start'],
                        'booking_time_start' => $item['booking_time_start'],
                        'booking_time_end'   => $item['booking_time_end'],
                        'slot_id'            => (int)$item['booking_slot_id'],
                        'booking_mode'       => (int)$item['booking_mode'],
                    ];
                }

                $added = $cart->addItems((int)$item['id'], (int)$item['catid'], (int)$item['quantity'], $item['attribute'], '', $booking);

                if (!$added) {
                    $d             = [];
                    $d['s']        = $s;
                    $d['info_msg'] = RenderFront::renderMessageQueue();

                    $layoutPE = new FileLayout('popup_error', null, array('component' => 'com_phocacart'));
                    $oE       = $layoutPE->render($d);
                    $response = array(
                        'status' => '0',
                        'popup' => $oE,
                        'error' => $d['info_msg']);
                    echo json_encode($response);
                    return;
                }

                //$catid	= Product::getCategoryByProductId((int)$item['id']);
                $cart->setFullItems();
                $cart->roundTotalAmount();
                $o = $o2 = '';
                // Content of the cart


                ob_start();
                echo $cart->render();
                $o = ob_get_contents();
                ob_end_clean();


                // Render the layout
                $d       = [];
                $d['s']  = $s;
                $layoutP = new FileLayout('popup_add_to_cart', null, array('component' => 'com_phocacart'));

                $d['link_checkout'] = Route::_(PhocaRoute::getCheckoutRoute((int)$item['id'], (int)$item['catid']));
                $d['link_continue'] = '';
                // It can happen that add to cart button will be e.g. in module and when the module will be displayed on checkout site:
                // If yes and one item will be added per AJAX, we need to refresh checkout site
                // If now and one item will be added per AJAX, everything is OK, nothing needs to be refreshed
                $d['checkout_view'] = (int)$item['checkoutview'];

                if ($added) {
                    $d['info_msg'] = Text::_('COM_PHOCACART_PRODUCT_ADDED_TO_SHOPPING_CART');
                } else {
                    $d['info_msg'] = Text::_('COM_PHOCACART_PRODUCT_NOT_ADDED_TO_SHOPPING_CART');
                }

                // Popup with info - Continue,Proceed to Checkout
                //ob_start();

                //$o2 = ob_get_contents();
                //ob_end_clean();


                $count  = $cart->getCartCountItems();
                $total  = "";
                $totalA = $cart->getCartTotalItems();
                if (!empty($totalA)) {
                     $layoutT = new FileLayout('cart_total', null, array('component' => 'com_phocacart'));
                     $dT = [];
                     $dT['s']  = $s;
                     $dT['total'] = $totalA;

                     $total = $layoutT->render($dT);
                    //$total = $price->getPriceFormat($totalA[0]['brutto']);
                    //$total = $totalA[0]['brutto'];
                }

                // Get the complete calculation total
                /*   $shippingEdit	= 0;
                   $shippingEdit	= $app->getInput()->get('shippingedit', 0, 'int');
                   $shippingId 	= $cart->getShippingId();
                   if (isset($shippingId) && (int)$shippingId > 0 && $shippingEdit == 0) {
                       $cart->addShippingCosts($shippingId);
                   }
                   // PAYMENT
                   $paymentEdit	= 0;
                   $paymentEdit	= $app->getInput()->get('paymentedit', 0, 'int');
                   $paymentMethod 	= $cart->getPaymentMethod();
                   if (isset($paymentMethod['id']) && (int)$paymentMethod['id'] > 0 && $paymentEdit == 0) {
                       $cart->addPaymentCosts($paymentMethod['id']);
                   }*/
                $cart->roundTotalAmount();
                $d['total']    = $cart->getTotal();
                $d['products'] = $cart->getFullItems();
                $productKey    = Product::getProductKey((int)$item['id'], $item['attribute']);


                $d['product'] = [];
                if (isset($d['products'][0][$productKey])) {
                    $d['product'] = $d['products'][0][$productKey];
                }

                $d['product']['current_added']     = $added;
                $d['product']['current_id']        = (int)$item['id'];
                $d['product']['current_catid']     = (int)$item['catid'];
                $d['product']['current_quantity']  = (int)$item['quantity'];
                $d['product']['current_attribute'] = $item['attribute'];

                $o2 = $layoutP->render($d);

                $response = array(
                    'status' => '1',
                    'item' => $o,
                    'popup' => $o2,
                    'count' => $count,
                    'total' => $total);

                if (
                    (int) $item['checkoutview'] === 1
                    && (int) Utils::getComponentParameters()->get('checkout_layout_mode', 0) === 1
                ) {
                    $sections = $this->renderOpcSections((new CheckoutStateService())->getOpcAffectedSections('cart'));
                    $response['opc'] = [
                        'sections' => $sections,
                        'state' => $this->opcState,
                    ];
                }

                echo json_encode($response);
                return;

            } else {
                $app->enqueueMessage(Text::_('COM_PHOCACART_PRODUCT_NOT_ADDED_TO_SHOPPING_CART'), 'error');
                $app->enqueueMessage(Text::_('COM_PHOCACART_PRODUCT_NOT_FOUND'), 'error');
            }
        } else {
            $app->enqueueMessage(Text::_('COM_PHOCACART_PRODUCT_NOT_ADDED_TO_SHOPPING_CART'), 'error');
            $app->enqueueMessage(Text::_('COM_PHOCACART_PRODUCT_NOT_SELECTED'), 'error');
        }

        $d             = [];
        $d['s']        = $s;
        $d['info_msg'] = RenderFront::renderMessageQueue();

        $layoutPE = new FileLayout('popup_error', null, array('component' => 'com_phocacart'));
        $oE       = $layoutPE->render($d);
        $response = array(
            'status' => '0',
            'popup' => $oE,
            'error' => $d['info_msg']);
        echo json_encode($response);
        return;
    }


    // Add item to cart
    function update($tpl = null) {

        if (!Session::checkToken('request')) {
            $response = array(
                'status' => '0',
                'error' => '<span class="ph-result-txt ph-error-txt">' . Text::_('JINVALID_TOKEN') . '</span>');
            echo json_encode($response);
            return;
        }

        $msgSuffix            = '';
        $app                  = Factory::getApplication();
        $s                    = RenderStyle::getStyles();
        $item                 = [];
        $item['id']           = $this->input->get('id', 0, 'int');
        $item['idkey']        = $this->input->get('idkey', '', 'string');
        $item['quantity']     = $this->input->get('quantity', 0, 'int');
        $item['catid']        = $this->input->get('catid', 0, 'int');
        $item['ticketid']     = $this->input->get('ticketid', 0, 'int');
        $item['quantity']     = $this->input->get('quantity', 0, 'int');
        $item['return']       = $this->input->get('return', '', 'string');
        $item['attribute']    = $this->input->get('attribute', array(), 'array');
        $item['checkoutview'] = $this->input->get('checkoutview', 0, 'int');
        $item['action']       = $this->input->get('action', '', 'string');


        $rights = new AccessRights();
        $itemProduct       = Product::getProduct($item['id'], $item['catid']);
        $r = [];
        $r['can_display_addtocart'] = $rights->canDisplayAddtocartAdvanced($itemProduct);

        if (!$r['can_display_addtocart']) {

            $app->enqueueMessage(Text::_('COM_PHOCACART_ERROR_NOT_ALLOWED_TO_ADD_PRODUCTS_TO_SHOPPING_CART'), 'error');


            $d             = [];
            $d['s']        = $s;
            $d['info_msg'] = RenderFront::renderMessageQueue();
            $layoutPE      = new FileLayout('popup_error', null, array('component' => 'com_phocacart'));
            $oE            = $layoutPE->render($d);
            $response      = array(
                'status' => '0',
                'popup' => $oE,
                'error' => $d['info_msg']);
            echo json_encode($response);
            return;
        }

        if ((int)$item['idkey'] != '' && $item['action'] != '') {

            $cart = new CartRendercheckout();

            // Get Phoca Cart Cart Module Parameters
            $module                                = ModuleHelper::getModule('mod_phocacart_cart');
            $paramsM                               = new Registry($module->params);
            $cart->params['display_image']         = $paramsM->get('display_image', 0);
            $cart->params['display_checkout_link'] = $paramsM->get('display_checkout_link', 1);
            $cart->params['display_product_tax_info'] = $paramsM->get('display_product_tax_info', 1);

            if ($item['action'] == 'delete') {
                $updated = $cart->updateItemsFromCheckout($item['idkey'], 0);

                if (!$updated) {

                    $d      = [];
                    $d['s'] = $s;
                    $app->enqueueMessage(Text::_('COM_PHOCACART_ERROR_PRODUCT_NOT_REMOVED_FROM_SHOPPING_CART') . $msgSuffix, 'error');
                    $d['info_msg'] = RenderFront::renderMessageQueue();;
                    $layoutPE = new FileLayout('popup_error', null, array('component' => 'com_phocacart'));
                    $oE       = $layoutPE->render($d);
                    $response = array(
                        'status' => '0',
                        'popup' => $oE,
                        'error' => $d['info_msg']);
                    echo json_encode($response);
                    return;
                }

                /*if ($updated) {
                    $app->enqueueMessage(Text::_('COM_PHOCACART_PRODUCT_REMOVED_FROM_SHOPPING_CART') . $msgSuffix, 'message');
                } else {
                    $app->enqueueMessage(Text::_('COM_PHOCACART_ERROR_PRODUCT_NOT_REMOVED_FROM_SHOPPING_CART') . $msgSuffix, 'error');
                }*/
            } else {// update
                $updated = $cart->updateItemsFromCheckout($item['idkey'], (int)$item['quantity']);

                if (!$updated) {

                    $d      = [];
                    $d['s'] = $s;
                    $app->enqueueMessage(Text::_('COM_PHOCACART_ERROR_PRODUCT_QUANTITY_NOT_UPDATED') . $msgSuffix, 'error');
                    $d['info_msg'] = RenderFront::renderMessageQueue();;
                    $layoutPE = new FileLayout('popup_error', null, array('component' => 'com_phocacart'));
                    $oE       = $layoutPE->render($d);
                    $response = array(
                        'status' => '0',
                        'popup' => $oE,
                        'error' => $d['info_msg']);
                    echo json_encode($response);
                    return;
                }
                /*if ($updated) {
                    $app->enqueueMessage(Text::_('COM_PHOCACART_PRODUCT_QUANTITY_UPDATED') .$msgSuffix , 'message');
                } else {
                    $app->enqueueMessage(Text::_('COM_PHOCACART_ERROR_PRODUCT_QUANTITY_NOT_UPDATED'). $msgSuffix, 'error');
                }*/
            }

            $cart->setFullItems();
            $cart->roundTotalAmount();
            $o = $o2 = '';

            ob_start();
            echo $cart->render();
            $o = ob_get_contents();
            ob_end_clean();


            $count  = $cart->getCartCountItems();
            $total  = "";
            $totalA = $cart->getCartTotalItems();
            if (!empty($totalA)) {
                 $layoutT = new FileLayout('cart_total', null, array('component' => 'com_phocacart'));
                 $dT = [];
                 $dT['s']  = $s;
                 $dT['total'] = $totalA;

                 $total = $layoutT->render($dT);
                //$total = $price->getPriceFormat($totalA[0]['brutto']);
                //$total = $totalA[0]['brutto'];
            }

            $response = array(
                'status' => '1',
                'item' => $o,
                'popup' => $o2,
                'count' => $count,
                'total' => $total);

            echo json_encode($response);
            return;
        }

        $response = array(
            'status' => '0',
            'popup' => '',
            'error' => '');
        echo json_encode($response);
        return;

    }

}

?>
