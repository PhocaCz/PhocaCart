<?php
/* @package Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license   http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license   http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */
namespace Phoca\Component\Phocacart\Site\View\Checkout;



defined('_JEXEC') or die();
use Phoca\Component\Phocacart\Administrator\Access\Access as PhocaAccess;
use Phoca\Component\Phocacart\Administrator\Captcha\Captcha;
use Phoca\Component\Phocacart\Administrator\Cart\CartRendercheckout;
use Phoca\Component\Phocacart\Administrator\Render\RenderFront;
use Phoca\Component\Phocacart\Administrator\Render\RenderJs;
use Phoca\Component\Phocacart\Administrator\Render\RenderMedia;
use Phoca\Component\Phocacart\Administrator\Render\RenderStyle;
use Phoca\Component\Phocacart\Administrator\Reward\Reward;
use Phoca\Component\Phocacart\Administrator\Route\Route as PhocaRoute;
use Phoca\Component\Phocacart\Administrator\Shipping\Shipping;
use Phoca\Component\Phocacart\Administrator\Time\Time;
use Phoca\Component\Phocacart\Administrator\User\User as PhocaUser;
use Phoca\Component\Phocacart\Administrator\User\UserGuestuser;
use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Language\Text;
use Phoca\Component\Phocacart\Administrator\Dispatcher\EventDispatcher;
use Phoca\Component\Phocacart\Administrator\Event;
use Phoca\Component\Phocacart\Site\Service\CheckoutStateService;
// jimport('joomla.application.component.view');
class HtmlView extends BaseHtmlView
{
    protected $t;
    protected $r;
    protected $p;
    protected $u;
    protected $gu;
    protected $item;
    protected $data;  // address data for output
    protected $form;  // address data for form
    protected $fields;// fields loaded for data and form to check if required fields are filled out
    protected $cart;
    protected $s;
    protected $a;

    function display($tpl = null) {


        $document = Factory::getApplication()->getDocument();
        $app      = Factory::getApplication();
        $uri      = Uri::getInstance();
        $this->u  = PhocaUser::getUser();
        $this->p  = $app->getParams();
        $this->t['opc'] = (int) $this->p->get('checkout_layout_mode', 0) === 1;
        $this->a  = new PhocaAccess();
        $this->s  = RenderStyle::getStyles();
        $guest    = UserGuestuser::getGuestUser();
        $reward   = new Reward();

        $actionUrl = $uri->toString();
        $opcReturn = (string) $app->getInput()->get('opc_return', '', 'raw');
        if ($opcReturn !== '') {
            $parts = parse_url($opcReturn);
            $currentHost = strtolower((string) $uri->getHost());
            $returnHost = strtolower((string) ($parts['host'] ?? ''));
            $returnPath = (string) ($parts['path'] ?? '');

            if ($returnPath !== '' && str_starts_with($returnPath, '/') && !str_starts_with($returnPath, '//')
                && ($returnHost === '' || $returnHost === $currentHost)) {
                $actionUrl = $returnPath
                    . (isset($parts['query']) ? '?' . $parts['query'] : '')
                    . (isset($parts['fragment']) ? '#' . $parts['fragment'] : '');
            }
        }

        $this->t['action']       = $actionUrl;
        $this->t['actionbase64'] = base64_encode($this->t['action']);
        $this->t['linkcheckout'] = Route::_(PhocaRoute::getCheckoutRoute());

        $this->t['checkout_desc']              = $this->p->get('checkout_desc', '');
        $this->t['checkout_desc']              = RenderFront::renderArticle($this->t['checkout_desc']);
        $this->t['stock_checkout']             = $this->p->get('stock_checkout', 0);
        $this->t['stock_checking']             = $this->p->get('stock_checking', 0);
        $this->t['guest_checkout']             = $this->p->get('guest_checkout', 0);
        $this->t['guest_checkout_auto_enable'] = $this->p->get('guest_checkout_auto_enable', 0);
        $this->t['icon_suffix']                = $this->p->get('icon_suffix', '-circle');
        $this->t['display_shipping_desc']      = $this->p->get('display_shipping_desc', 0);
        $this->t['display_payment_desc']       = $this->p->get('display_payment_desc', 0);
        $this->t['zero_shipping_price']        = $this->p->get('zero_shipping_price', 1);
        $this->t['zero_payment_price']         = $this->p->get('zero_payment_price', 1);
        $this->t['checkout_scroll']            = $this->p->get('checkout_scroll', 1);
        $this->t['enable_coupons']             = $this->p->get('enable_coupons', 2);
        $this->t['shippingmethods'] = [];
        $this->t['paymentmethods'] = [];
        $this->t['enable_rewards']             = $this->p->get('enable_rewards', 1);
        $this->t['checkout_icon_status']       = $this->p->get('checkout_icon_status', 1);
        $this->t['display_webp_images']        = $this->p->get('display_webp_images', 0);

        $this->t['skip_shipping_method']              = $this->p->get('skip_shipping_method', 0);
        $this->t['skip_payment_method']               = $this->p->get('skip_payment_method', 0);
        $this->t['automatic_shipping_method_setting'] = $this->p->get('automatic_shipping_method_setting', 0);
        $this->t['automatic_payment_method_setting']  = $this->p->get('automatic_payment_method_setting', 0);
        $this->t['display_apply_coupon_form']         = $this->p->get('display_apply_coupon_form', 1);
        $this->t['display_apply_reward_points_form']  = $this->p->get('display_apply_reward_points_form', 1);

        $this->t['delivery_billing_same_enabled']     = $this->p->get('delivery_billing_same_enabled', 0);

        $this->t['tax_calculation']     = $this->p->get('tax_calculation', 0);

        $this->t['checkout_edit_address_desc']		= (int)$this->p->get( 'checkout_edit_address_desc', 0 );// Article ID
        $this->t['checkout_edit_shipping_desc']		= (int)$this->p->get( 'checkout_edit_shipping_desc', 0 );// Article ID
        $this->t['checkout_edit_payment_desc']		= (int)$this->p->get( 'checkout_edit_payment_desc', 0 );// Article ID

        // Specific CSS for different tax events - tax class indicator
        switch ((int)$this->t['tax_calculation']){
            case 2:
                $this->t['tax_calculation_class'] = ' phTaxBoxTaxInclusive';
            break;
            case 1:
                $this->t['tax_calculation_class'] = ' phTaxBoxTaxExclusive';
            break;
            case 0:
            default:
                $this->t['tax_calculation_class'] = ' phTaxBoxNoTax';
            break;
        }


        // Message set in Openting Times class
        Time::checkOpeningTimes();

        // Enable guest checkout automatically
        if ($this->t['guest_checkout'] == 1 && $this->t['guest_checkout_auto_enable'] == 1) {
            //$guest	= new UserGuestuser();
            //$guest->setGuestUser(1);
            $guest = UserGuestuser::setGuestUser(1);
        }





        // Not ready yet
        // Checkout cart can be changed by ajax
        // But not module cart, no shipping, no payment is refreshed, no plus/minus (touchspin.js) refreshed
        //RenderJs::renderAjaxUpdateCart();// used only in POS


        // Cart
        $this->cart = new CartRendercheckout();
        $this->cart->setFullItems();


        if ((int)$this->u->id > 0) {
            $this->a->login = 1;
        } else if ($guest) {
            $this->a->login = 2;
        }


        // Shipping and Payment rules will be checked including rounding
        $this->cart->roundTotalAmount();


        // Is there even a shipping or payment (or is active based on criterias)
        $total = $this->cart->getTotal();
        $checkoutStateService = new CheckoutStateService();


        // --- Display checkboxes

        // Terms and Conditions
        $this->t['display_checkout_toc_checkbox'] = $this->p->get('display_checkout_toc_checkbox', 2);
        if ($this->t['display_checkout_toc_checkbox'] > 0) {
            $this->t['terms_conditions_custom_label_text'] = $this->p->get('terms_conditions_custom_label_text', 0);
            $linkTerms                                     = Route::_(PhocaRoute::getTermsRoute(0, 0, 'tmpl=component'));
            $defaultText                                   = Text::_('COM_PHOCACART_I_HAVE_READ_AND_AGREE_TO_THE') . ' <a href="' . $linkTerms . '" class="ph-js-window-popup" data-popup-name="phWindowPopupTerms" data-popup-rw="2" data-popup-rh="1.6">' . Text::_('COM_PHOCACART_TERMS_AND_CONDITIONS') . '</a>';
            $this->t['terms_conditions_label_text']        = RenderFront::renderArticle((int)$this->t['terms_conditions_custom_label_text'], 'html', $defaultText);
        }

        // Digital Waiver
        $this->t['display_checkout_digital_waiver_checkbox'] = $this->p->get('display_checkout_digital_waiver_checkbox', 0);
        if ($this->t['display_checkout_digital_waiver_checkbox'] > 0) {
            $this->t['checkout_digital_waiver_checkbox_label_text'] = $this->p->get('checkout_digital_waiver_checkbox_label_text', 0);
            $defaultDigitalText = Text::_('COM_PHOCACART_DIGITAL_WITHDRAWAL_WAIVER_CHECKBOX_TEXT');
            $this->t['checkout_digital_waiver_checkbox_label_text'] = RenderFront::renderArticle((int)$this->t['checkout_digital_waiver_checkbox_label_text'], 'html', $defaultDigitalText);

            // Conditions:
            $this->t['display_checkout_digital_waiver_condition'] = $this->p->get('display_checkout_digital_waiver_condition', 2);

            $displayCheckoutDigitalWaiverCheckbox = $this->t['display_checkout_digital_waiver_checkbox'];
            if($this->t['display_checkout_digital_waiver_condition'] == 1) {
                // Always display
                $displayCheckoutDigitalWaiverCheckbox = 1;
            } else if($this->t['display_checkout_digital_waiver_condition'] == 2) {
                // All digital
                if (isset($total[0]['countdigitalproducts']) && (int)$total[0]['countdigitalproducts'] > 0
                && isset($total[0]['countallproducts']) && (int)$total[0]['countallproducts'] > 0
                && (int)$total[0]['countdigitalproducts'] == (int)$total[0]['countallproducts']) {
                    $displayCheckoutDigitalWaiverCheckbox = 1;
                } else {
                    $displayCheckoutDigitalWaiverCheckbox = 0;
                }
            } else if($this->t['display_checkout_digital_waiver_condition'] == 3) {
                // Any digital
                if (isset($total[0]['countdigitalproductscomplete']) && (int)$total[0]['countdigitalproductscomplete'] > 0) {
                    $displayCheckoutDigitalWaiverCheckbox = 1;
                } else {
                    $displayCheckoutDigitalWaiverCheckbox = 0;
                }
            }
            $this->t['display_checkout_digital_waiver_checkbox'] = $displayCheckoutDigitalWaiverCheckbox;

        }

        // Checkout Privacy checkbox
        $this->t['display_checkout_privacy_checkbox'] = $this->p->get('display_checkout_privacy_checkbox', 0);
        if ($this->t['display_checkout_privacy_checkbox'] > 0) {
            $this->t['checkout_privacy_checkbox_label_text'] = $this->p->get('checkout_privacy_checkbox_label_text', 0);
            $this->t['checkout_privacy_checkbox_label_text'] = RenderFront::renderArticle((int)$this->t['checkout_privacy_checkbox_label_text'], 'html', '');
        }

        // Newsletter
        $this->t['display_checkout_newsletter_checkbox'] = $this->p->get('display_checkout_newsletter_checkbox', 0);
        if ($this->t['display_checkout_newsletter_checkbox'] > 0) {
            $this->t['checkout_newsletter_checkbox_label_text'] = $this->p->get('checkout_newsletter_checkbox_label_text', 0);
            $this->t['checkout_newsletter_checkbox_label_text'] = RenderFront::renderArticle((int)$this->t['checkout_newsletter_checkbox_label_text'], 'html', '');
        }

        $this->t['enable_captcha_checkout'] = Captcha::enableCaptchaCheckout();

        $scrollTo = 'phCheckoutCartBox';// = '';

        // ---



        $this->a->shippingnotused = $checkoutStateService->isShippingNotUsed($total);
        $this->a->paymentnotused  = $checkoutStateService->isPaymentNotUsed($total);

        // COUPONS - Coupon can be added in payment method or below calculation
        $this->t['couponcodevalue'] = '';
        if ($this->cart->getCouponCode() != '') {
            $this->t['couponcodevalue'] = $this->cart->getCouponCode();

        }

        // REWARD POINTS - reward points can be added in payment method or below the calculation
        $this->t['rewards']          = [];
        $this->t['rewards']['apply'] = false;
        if ($this->t['enable_rewards']) {
            if ($this->u->id > 0) {
                $this->t['rewards']['needed']    = $this->cart->getRewardPointsNeeded();
                $this->t['rewards']['usertotal'] = $reward->getTotalPointsByUserId($this->u->id);

                $this->t['rewards']['usedvalue'] = '';
                if ($this->cart->getRewardPointsUsed() != '' && (int)$this->cart->getRewardPointsUsed() > 0) {
                    $this->t['rewards']['usedvalue'] = $this->cart->getRewardPointsUsed();
                }

                if ($this->t['rewards']['usertotal'] > 0) {
                    $this->t['rewards']['text']  = '<small>(' . Text::_('COM_PHOCACART_AVAILABLE_REWARD_POINTS') . ': ' . (int)$this->t['rewards']['usertotal'] . ', ' . Text::_('COM_PHOCACART_MAXIMUM_REWARD_POINTS_TO_USE') . ': ' . (int)$this->t['rewards']['needed'] . ')</small>';
                    $this->t['rewards']['apply'] = true;
                }
            }
        }

        // Numbers
        $this->t['nl'] = 1;                     // Login
        $this->t['na'] = 2;                     // Address
        $this->t['ns'] = 3;                     // Shipping
        $this->t['np'] = 4;                     // Payment
        if ($this->a->shippingnotused == 1) {
            $this->t['np'] = 3;
        }

        if ($this->a->login == 1 || $this->a->login == 2) {

            // =======
            // ADDRESS
            // =======
            $addressState = $checkoutStateService->buildAddressState(
                $this->a,
                $this->t,
                $this->u,
                function ($modelData) {
                    return $this->get($modelData);
                },
                $app->getInput()->get('addressedit', 0, 'int'),
                $scrollTo,
                $this->t['opc']
            );

            $this->fields = $addressState['fields'];
            if (array_key_exists('data', $addressState)) {
                $this->data = $addressState['data'];
            }
            if (array_key_exists('form', $addressState)) {
                $this->form = $addressState['form'];
            }
            $scrollTo = $addressState['scrollTo'];


            $shippingState = $checkoutStateService->buildShippingState(
                $this->a,
                $this->t,
                $this->cart,
                $this->u,
                $total,
                $this->t['opc'] ? 0 : $app->getInput()->get('shippingedit', 0, 'int'),
                $scrollTo,
                $this->t['opc']
            );
            $total = $shippingState['total'];
            $scrollTo = $shippingState['scrollTo'];

            $paymentState = $checkoutStateService->buildPaymentState(
                $this->a,
                $this->t,
                $this->cart,
                $this->u,
                $total,
                $this->t['opc'] ? 0 : $app->getInput()->get('paymentedit', 0, 'int'),
                $scrollTo,
                $this->t['opc']
            );
            $total = $paymentState['total'];
            $scrollTo = $paymentState['scrollTo'];
        }

        //  Rounding set before checking shipping and payment method
        //	$this->cart->roundTotalAmount();

        // Resolve final section visibility after all shipping and payment rules ran.
        $checkoutState = $checkoutStateService->resolveFinalState([
            'login'          => $this->a->login ?? 0,
            'addressview'    => $this->a->addressview ?? 0,
            'shippingview'   => $this->a->shippingview ?? 0,
            'shippingnotused'=> $this->a->shippingnotused ?? 0,
            'paymentview'    => $this->a->paymentview ?? 0,
            'paymentnotused' => $this->a->paymentnotused ?? 0,
            'confirm'        => $this->a->confirm ?? 0,
        ], empty($this->cart->getItems()), $scrollTo);

        foreach ($checkoutState['state'] as $name => $value) {
            $this->a->$name = $value;
        }

        $scrollTo = $checkoutState['scrollTo'];
        $this->t['opc_confirm_visible'] = $this->t['opc']
            && !empty($this->cart->getItems())
            && in_array((int) ($this->a->login ?? 0), [1, 2], true)
            && (int) ($this->a->addressview ?? 0) === 1
            && (int) ($this->a->shippingview ?? 0) === 1;

        // VIEW - CONFIRM - all items added
        if ($this->a->confirm == 1 || $this->t['opc_confirm_visible']) {
            // Custom "Confirm Order" Text
            $this->cart->roundTotalAmount();
            $total                         = $this->cart->getTotal();
            $totalBrutto                   = isset($total[0]['brutto']) ? $total[0]['brutto'] : 0;
            $this->t['confirm_order_text'] = RenderFront::getConfirmOrderText($totalBrutto);
        }


        $media = RenderMedia::getInstance('main');
        $media->loadBase();
        $media->loadCheckoutStyles($this->t['opc']);
        //$media->loadChosen();
        $media->loadWindowPopup();


        $media->loadTouchSpin('quantity', $this->s['i']);
        //RenderJs::renderAjaxUpdateCart(); used only in POS

        //Scroll to
        if (!$this->t['opc']) {
            if ($this->t['checkout_scroll'] == 0) {
                $scrollTo = '';
            }
            if ($scrollTo == '') {
            } else if ($scrollTo == 'phcheckoutaddressedit' || $scrollTo == 'phcheckoutshippingedit' || $scrollTo == 'phcheckoutpaymentedit') {
                RenderJs::renderJsScrollTo($scrollTo, 2);
            } else if ($scrollTo == 'phcheckoutpaymentview') {
                RenderJs::renderJsScrollTo($scrollTo, 1);
            } else {
                RenderJs::renderJsScrollTo('phCheckoutCartBox', 2);
            }
        }


        // Render the cart (here because it can be changed above - shipping can be added)
        //$total				= $this->cart->getTotal();



        $this->t['cartoutput'] = $this->cart->render();

        $this->t['cartempty'] = $this->cart->getCartCountItems() > 0 ? false : true;

        $this->t['stockvalid']          = $this->cart->getStockValid();
        $this->t['minqtyvalid']         = $this->cart->getMinimumQuantityValid();
        $this->t['maxqtyvalid']         = $this->cart->getMaximumQuantityValid();
        $this->t['minmultipleqtyvalid'] = $this->cart->getMinimumMultipleQuantityValid();

        $media->loadSpec();

        $this->_prepareDocument();

        // Plugins ------------------------------------------
        $this->t['total'] = $total;

        $this->t['event'] = new \stdClass();

        $results = EventDispatcher::dispatch(new Event\View\Checkout\AfterCart('com_phocacart.checkout', $this->a, $this->p, $this->t['total']));
        $this->t['event']->onCheckoutAfterCart = trim(implode("\n", $results));

        $results = EventDispatcher::dispatch(new Event\View\Checkout\AfterLogin('com_phocacart.checkout', $this->a, $this->p, $this->t['total']));
        $this->t['event']->onCheckoutAfterLogin = trim(implode("\n", $results));

        $results = EventDispatcher::dispatch(new Event\View\Checkout\AfterAddress('com_phocacart.checkout', $this->a, $this->p, $this->t['total']));
        $this->t['event']->onCheckoutAfterAddress = trim(implode("\n", $results));

        $results = EventDispatcher::dispatch(new Event\View\Checkout\AfterShipping('com_phocacart.checkout', $this->a, $this->p, $this->t['total']));
        $this->t['event']->onCheckoutAfterShipping = trim(implode("\n", $results));

        $results = EventDispatcher::dispatch(new Event\View\Checkout\AfterPayment('com_phocacart.checkout', $this->a, $this->p, $this->t['total']));
        $this->t['event']->onCheckoutAfterPayment = trim(implode("\n", $results));

        $results = EventDispatcher::dispatch(new Event\View\Checkout\AfterConfirm('com_phocacart.checkout', $this->a, $this->p, $this->t['total']));
        $this->t['event']->onCheckoutAfterConfirm = trim(implode("\n", $results));

        // END Plugins --------------------------------------

        $media->loadSpec();

        $checkoutLayoutMode = (int) $this->p->get('checkout_layout_mode', 0);
        $this->t['opc'] = $checkoutLayoutMode === 1;
        $this->setLayout($checkoutLayoutMode === 1 ? 'default_onepage' : 'default');

        if ($checkoutLayoutMode === 1) {
            EventDispatcher::dispatch(new Event\Shipping\PrepareCheckoutAssets(
                'com_phocacart.checkout',
                Shipping::getPublishedMethodsForCheckoutAssets()
            ));

            $webAssetManager = $this->document->getWebAssetManager();
            $webAssetManager->registerAndUseScript(
                'com_phocacart.onepagecheckout',
                'media/com_phocacart/js/phoca/phocaonepagecheckout.js',
                ['version' => 'auto'],
                ['defer' => true]
            );
        }

        parent::display($tpl);
    }

    public function getOpcState(): array
    {
        return [
            'login' => (int) ($this->a->login ?? 0),
            'guest' => (int) ($this->a->login ?? 0) === 2 ? 1 : 0,
            'addressadded' => (int) ($this->a->addressadded ?? 0),
            'addressedit' => (int) ($this->a->addressedit ?? 0),
            'addressview' => (int) ($this->a->addressview ?? 0),
            'shippingadded' => (int) ($this->a->shippingadded ?? 0),
            'shippingedit' => (int) ($this->a->shippingedit ?? 0),
            'shippingview' => (int) ($this->a->shippingview ?? 0),
            'shippingnotused' => (int) ($this->a->shippingnotused ?? 0),
            'paymentadded' => (int) ($this->a->paymentadded ?? 0),
            'paymentedit' => (int) ($this->a->paymentedit ?? 0),
            'paymentview' => (int) ($this->a->paymentview ?? 0),
            'paymentnotused' => (int) ($this->a->paymentnotused ?? 0),
            'confirm' => (int) ($this->a->confirm ?? 0),
            'cartempty' => !empty($this->t['cartempty']) ? 1 : 0,
            'opc_confirm_visible' => !empty($this->t['opc_confirm_visible']) ? 1 : 0,
        ];
    }

    protected function _prepareDocument() {
        RenderFront::prepareDocument($this->document, $this->p, false, false, Text::_('COM_PHOCACART_CHECKOUT'));
    }
}

