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
use Phoca\Component\Phocacart\Administrator\Cart\CartRendercheckout;
use Phoca\Component\Phocacart\Administrator\Compare\Compare;
use Phoca\Component\Phocacart\Administrator\Coupon\Coupon;
use Phoca\Component\Phocacart\Administrator\Currency\Currency;
use Phoca\Component\Phocacart\Administrator\Order\Order;
use Phoca\Component\Phocacart\Administrator\Payment\Payment;
use Phoca\Component\Phocacart\Administrator\Price\Price;
use Phoca\Component\Phocacart\Administrator\Product\Product;
use Phoca\Component\Phocacart\Administrator\Reward\Reward;
use Phoca\Component\Phocacart\Administrator\Route\Route as PhocaRoute;
use Phoca\Component\Phocacart\Administrator\Stock\Stock;
use Phoca\Component\Phocacart\Administrator\User\User as PhocaUser;
use Phoca\Component\Phocacart\Administrator\User\UserGuestuser;
use Phoca\Component\Phocacart\Administrator\Utils\Utils;
use Joomla\CMS\Session\Session;
use Joomla\CMS\MVC\Controller\FormController;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Router\Route;
use Phoca\Component\Phocacart\Administrator\Dispatcher\EventDispatcher;
use Phoca\Component\Phocacart\Administrator\Event;
use Phoca\Component\Phocacart\Site\Service\CheckoutActionService;

class CheckoutController extends FormController
{
    public $t;

    /*
     * Add product to cart
     */
    public function add() {

        Session::checkToken() or jexit('Invalid Token');

        $app               = Factory::getApplication();
        $item              = [];
        $item['id']        = $this->input->get('id', 0, 'int');
        $item['catid']     = $this->input->get('catid', 0, 'int');
        $item['quantity']  = $this->input->get('quantity', 0, 'int');
        $item['return']    = $this->input->get('return', '', 'string');
        $item['attribute'] = $this->input->get('attribute', array(), 'array');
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

                $rights                                 = new AccessRights();
                $this->t['can_display_addtocart']       = $rights->canDisplayAddtocartAdvanced($itemP);
                $this->t['can_display_addtocart_price'] = $rights->canDisplayAddtocartPrice($itemP, $priceA);
                $this->t['can_display_addtocart_stock'] = $rights->canDisplayAddtocartStock($itemP, $stock);

                if (!$this->t['can_display_addtocart']) {
                    $app->enqueueMessage(Text::_('COM_PHOCACART_ERROR_NOT_ALLOWED_TO_ADD_PRODUCTS_TO_SHOPPING_CART'), 'error');
                    $app->redirect(base64_decode($item['return']));
                }

                if (!$this->t['can_display_addtocart_price']) {
                    $app->enqueueMessage(Text::_('COM_PHOCACART_ERROR_NOT_ALLOWED_TO_ADD_PRODUCTS_TO_SHOPPING_CART'), 'error');
                    $app->enqueueMessage(Text::_('COM_PHOCACART_PRICE_IS_ZERO'), 'error');
                    $app->redirect(base64_decode($item['return']));
                }

                if (!$this->t['can_display_addtocart_stock']) {
                    $app->enqueueMessage(Text::_('COM_PHOCACART_ERROR_NOT_ALLOWED_TO_ADD_PRODUCTS_TO_SHOPPING_CART'), 'error');
                    $app->enqueueMessage(Text::_('COM_PHOCACART_STOCK_IS_EMPTY'), 'error');
                    $app->redirect(base64_decode($item['return']));
                }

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

                $cart = new Cart();
                $added = $cart->addItems((int)$item['id'], (int)$item['catid'], (int)$item['quantity'], $item['attribute'], '', $booking);

                if ($added) {
                    $app->enqueueMessage(Text::_('COM_PHOCACART_PRODUCT_ADDED_TO_SHOPPING_CART'), 'message');
                } else {
                    $app->enqueueMessage(Text::_('COM_PHOCACART_PRODUCT_NOT_ADDED_TO_SHOPPING_CART'), 'error');
                }
            } else {
                $app->enqueueMessage(Text::_('COM_PHOCACART_PRODUCT_NOT_ADDED_TO_SHOPPING_CART'), 'error');
                $app->enqueueMessage(Text::_('COM_PHOCACART_PRODUCT_NOT_FOUND'), 'error');
            }
        } else {
            $app->enqueueMessage(Text::_('COM_PHOCACART_PRODUCT_NOT_ADDED_TO_SHOPPING_CART'), 'error');
            $app->enqueueMessage(Text::_('COM_PHOCACART_PRODUCT_NOT_SELECTED'), 'error');
        }

        //$app->redirect(Route::_('index.php?option=com_phocacart&view=checkout'));
        $app->redirect(base64_decode($item['return']));
    }

    /*
     * Change currency
     */
    public function currency() {
        Session::checkToken() or jexit('Invalid Token');
        $app            = Factory::getApplication();
        $item           = [];
        $item['id']     = $this->input->get('id', 0, 'int');
        $item['return'] = $this->input->get('return', '', 'string');

        //$currency = new Currency();
        //$currency->setCurrentCurrency((int)$item['id']);

        Currency::setCurrentCurrency((int)$item['id']);

        $app->redirect(base64_decode($item['return']));
    }

    /*
     * Save billing and shipping address
     */

    public function saveaddress() {

        Session::checkToken() or jexit('Invalid Token');
        $app                    = Factory::getApplication();
        $item                   = [];
        $item['return']         = $this->input->get('return', '', 'string');
        $item['jform']          = $this->input->get('jform', array(), 'array');
        $item['phcheckoutbsas'] = $this->input->get('phcheckoutbsas', false, 'string');



        $paramsC                       = Utils::getComponentParameters();
        $delivery_billing_same_enabled = $paramsC->get('delivery_billing_same_enabled', 0);

        if ((int)$delivery_billing_same_enabled == -1) {
            // if some shipping rule is based on shipping address and "delivery_billing_same_enabled" parameter is completery removed
            // the check all the shipping rules completely
            $item['phcheckoutbsas'] = false;
        }

        $guest = UserGuestuser::getGuestUser();
        $msgSuffix = '<span id="ph-msg-ns" class="ph-hidden"></span>';
        $model = $this->getModel('checkout');
        $result = (new CheckoutActionService())->saveAddress(
            $model,
            $item['jform'],
            (bool) $guest,
            (bool) $item['phcheckoutbsas']
        );

        foreach ($result['messages'] as $message) {
            $suffix = ($message['type'] === 'error' && ($result['reason'] ?? '') !== 'validation') ? $msgSuffix : '';
            $app->enqueueMessage($message['text'] . $suffix, $message['type']);
        }

        $app->redirect(base64_decode($item['return']));
    }


    /*
    * Save shipping method
    */

    public function saveshipping() {

        Session::checkToken() or jexit('Invalid Token');
        $app                   = Factory::getApplication();
        $item                  = [];
        $item['return']        = $this->input->get('return', '', 'string');
        $item['phshippingopt'] = $this->input->get('phshippingopt', array(), 'array');
        // Must be array because one shipping plugin can be used in more methods
        $item['phshippingmethodfield'] = $this->input->get('phshippingmethodfield', array(), 'array');
        $guest                 = UserGuestuser::getGuestUser();
        $msgSuffix             = '<span id="ph-msg-ns" class="ph-hidden"></span>';

        $checkPayment = 0;
        $idShipping = 0;
        if (!empty($item['phshippingopt']) && isset($item['phshippingopt'][0]) && (int)$item['phshippingopt'][0] > 0) {

            $model = $this->getModel('checkout');

            $idShipping = (int)$item['phshippingopt'][0];
            $shippingParams = isset($item['phshippingmethodfield'][$idShipping]) ? $item['phshippingmethodfield'][$idShipping] : [];


            if ($guest) {
                if (!$model->saveShippingGuest($idShipping, $shippingParams)) {
                    $msg = Text::_('COM_PHOCACART_ERROR_DATA_NOT_STORED');
                    $app->enqueueMessage($msg . $msgSuffix, 'error');
                } else {
                    $msg = Text::_('COM_PHOCACART_SUCCESS_DATA_STORED');
                    $app->enqueueMessage($msg, 'message');
                    $checkPayment = 1;
                }

            } else {
                if (!$model->saveShipping($idShipping, $shippingParams)) {
                    $msg = Text::_('COM_PHOCACART_ERROR_DATA_NOT_STORED');
                    $app->enqueueMessage($msg . $msgSuffix, 'error');
                } else {
                    $msg = Text::_('COM_PHOCACART_SUCCESS_DATA_STORED');
                    $app->enqueueMessage($msg, 'message');
                    $checkPayment = 1;
                }
            }

        } else {
            $msg = Text::_('COM_PHOCACART_NO_SHIPPING_METHOD_SELECTED');
            $app->enqueueMessage($msg . $msgSuffix, 'error');
        }


        // CHECK PAYMENT
        if ($checkPayment == 1) {
            //Payment::removePayment($guest, 0);// Don't remove coupon by guests
            $cart = new CartRendercheckout();
            $cart->setInstance(2);//checkout
            $cart->setType(array(0, 1));
            $cart->setFullItems();
            $cart->updatePayment($idShipping);// check payment in cart if it is valid
        }


        $app->redirect(base64_decode($item['return']));
    }

    /*
     * Save payment method and coupons
     */

    public function savepayment() {

        Session::checkToken() or jexit('Invalid Token');
        $app                  = Factory::getApplication();
        $item                 = [];
        $item['return']       = $this->input->get('return', '', 'string');
        $item['phpaymentopt'] = $this->input->get('phpaymentopt', array(), 'array');
        // Must be array because one shipping plugin can be used in more methods
        $item['phpaymentmethodfield'] = $this->input->get('phpaymentmethodfield', array(), 'array');
        $item['phcoupon']     = $this->input->get('phcoupon', -1, 'string');// -1 ... no form data, '' ... form data yes but empty (e.g. when removing coupon)
        $item['phreward']     = $this->input->get('phreward', -1, 'int');   // -1 ... no form data, 0 ... form data yes but it is set to not use points (0)
        $guest                = UserGuestuser::getGuestUser();
        $user                 = PhocaUser::getUser();
        $params               = $app->getParams();
        $msgSuffix            = '<span id="ph-msg-ns" class="ph-hidden"></span>';
        $guest_checkout       = $params->get('guest_checkout', 0);
        $enable_coupons       = $params->get('enable_coupons', 2);

        // Coupon
        // 1) we save payment without coupon form --> phcoupon = -1 ==> $couponId = -1 (in model the coupon will be ignored when saving to not change current value
        // 2) we save payment with coupon form and ask the coupon class for $couponId
        // 2a) $couponId == -2 ... empty string was set which means to remove coupon ==> $couponId = 0
        // 2b) $couponId == 0 ... coupon is not valid ==> $couponId = 0
        // 2c) $couponId > 0 ... coupon is valid ==> $couponId > 0
        //
        // What is the difference between 2a) and 2b) - in database there is no difference but we need to differentiate messages for the customers (coupon empty vs. coupon not valid)
        // IMPORTANT:
        // $item['phcoupon'] = -1 ... coupon is not included in sent payment form
        // $couponId = -1 ... coupon will be ignored in model when saving to database because to not change the current value
        // $coupoiId = -2 ... coupon was included in sent payment form but it was empty (empty means that user just want to remove it), we need -2 for message only, in database we set it to 0

        $idPayment = 0;
        if (!empty($item['phpaymentopt']) && isset($item['phpaymentopt'][0]) && (int)$item['phpaymentopt'][0] > 0) {

            $idPayment = (int)$item['phpaymentopt'][0];
            $paymentParams = isset($item['phpaymentmethodfield'][$idPayment]) ? $item['phpaymentmethodfield'][$idPayment] : [];

            // Coupon
            if ($item['phcoupon'] === -1) {
                $couponId = -1;// coupon data was not sent in the form, don't touch its data in db
            } else {
                $msgExists = 0;
                $couponId  = $this->getCouponIdByCouponCode($item['phcoupon']);

                // Coupons disabled
                if ($enable_coupons == 0 && $item['phcoupon'] != '' && $item['phcoupon'] !== -1) {
                    $app->enqueueMessage(Text::_('COM_PHOCACART_APPLYING_COUPONS_IS_DISABLED') . $msgSuffix, 'error');
                    $couponId  = 0;// Remove coupon
                    $msgExists = 1;//
                }

                // Cupon only allowed for logged in users or guest checkout
                // Guest Checkout is still not enabled so we have message for a) not logged in users or b) not started guest checkout users
                if ($enable_coupons == 2 && $item['phcoupon'] !== '' && $item['phcoupon'] !== -1) {
                    if (!$guest) {
                        if ((int)$user->id < 1) {
                            if ($guest_checkout == 1) {
                                $app->enqueueMessage(Text::_('COM_PHOCACART_PLEASE_LOG_IN_OR_ENABLE_GUEST_CHECKOUT_TO_APPLY_COUPON_FIRST') . $msgSuffix, 'error');
                                $msgExists = 1;
                            } else {
                                $app->enqueueMessage(Text::_('COM_PHOCACART_PLEASE_LOG_IN_TO_APPLY_COUPON_FIRST') . $msgSuffix, 'error');
                                $msgExists = 1;
                            }
                            $couponId = 0;
                        }
                    }
                }

                if ($couponId === -2) {
                    // Coupon code is empty which means we remove the coupon code
                    $msg = Text::_('COM_PHOCACART_COUPON_NOT_SET');
                    $app->enqueueMessage($msg, 'message');
                    $couponId = 0;// Remove coupon
                } else if (!$couponId) {
                    // Coupon code just not valid
                    if ($msgExists == 1) {
                        // error message set so don't add another message
                    } else {
                        $msg = Text::_('COM_PHOCACART_COUPON_INVALID_EXPIRED_REACHED_USAGE_LIMIT');
                        $app->enqueueMessage($msg . $msgSuffix, 'error');
                    }


                    $couponId = 0;// Possible feature request - couponId can be set to -1 to be ignored when saving. E.g. not valied coupon will not remove previously added valid coupon
                } else {
                    // Coupon code successfuly tested
                    $msg = Text::_('COM_PHOCACART_COUPON_ADDED');
                    $app->enqueueMessage($msg, 'message');
                }
            }


            // Reward Points
            if ($item['phreward'] === -1) {
                $rewards['used'] = -1;// reward points not sent in the form, don't touch its data in db
            } else {

                $rewards = $this->getRewardPointsByRewardPointsCode($item['phreward']);
                if ($rewards['used'] === false) {
                    $msg = Text::_('COM_PHOCACART_REWARD_POINTS_NOT_ADDED');
                    $app->enqueueMessage($msg . $msgSuffix, 'error');
                } else if ($rewards['used'] === 0) {
                    $msg = Text::_('COM_PHOCACART_REWARD_POINTS_REMOVED');
                    $app->enqueueMessage($msg, 'message');
                } else {
                    $msg = Text::_('COM_PHOCACART_REWARD_POINTS_ADDED');
                    $app->enqueueMessage($msg, 'message');
                }
            }


            $model = $this->getModel('checkout');

            if ($guest) {
                // 1) GUEST
                // Guest enabled
                if (!$model->savePaymentAndCouponGuest($idPayment, $couponId, $paymentParams)) {
                    $msg = Text::_('COM_PHOCACART_ERROR_DATA_NOT_STORED');
                    $app->enqueueMessage($msg . $msgSuffix, 'error');
                } else {
                    $msg = Text::_('COM_PHOCACART_SUCCESS_DATA_STORED');
                    $app->enqueueMessage($msg, 'message');
                }
            } else if ((int)$user->id < 1) {

                // 2) PRE-GUEST/PRE-LOGIN - NOT LOGGED IN OR STILL NOT ENABLED GUEST CHECKOUT
                // Guest not enabled yet MOVECOUPON
                if (!$model->savePaymentAndCouponGuest($idPayment, $couponId, $paymentParams)) {
                    $msg = Text::_('COM_PHOCACART_ERROR_DATA_NOT_STORED');
                    $app->enqueueMessage($msg . $msgSuffix, 'error');

                } else {
                    $msg = Text::_('COM_PHOCACART_SUCCESS_DATA_STORED');
                    $app->enqueueMessage($msg, 'message');

                }

            } else {
                // 3) LOGGED IN USER
                if (!$model->savePaymentAndCouponAndReward($idPayment, $couponId, $rewards['used'], $paymentParams)) {
                    $msg = Text::_('COM_PHOCACART_ERROR_DATA_NOT_STORED');
                    $app->enqueueMessage($msg . $msgSuffix, 'error');
                } else {
                    $msg = Text::_('COM_PHOCACART_SUCCESS_DATA_STORED');
                    $app->enqueueMessage($msg, 'message');
                }
            }


        } else {
            $msg = Text::_('COM_PHOCACART_NO_PAYMENT_METHOD_SELECTED');
            $app->enqueueMessage($msg . $msgSuffix, 'error');
        }
        $app->redirect(base64_decode($item['return']));
    }

    /*
     * Save coupon only
     */

    public function savecoupon() {


        /* There are following situations:
        a) user is not logged in and will log in - regarding coupon user is taken as guest checkout (internally in session - so even guest checkout is disabled)
        b) user is not logged in and will enable guest checkout - regarding coupon user is taken as guestcheckou (internally in session - so even guest checkout is disabled)
        c) user is logged in
        d) user enabled guest checkout
        */

        Session::checkToken() or jexit('Invalid Token');
        $app              = Factory::getApplication();
        $item             = [];
        $item['return']   = $this->input->get('return', '', 'string');
        $item['phcoupon'] = $this->input->get('phcoupon', '', 'string');
        $guest            = UserGuestuser::getGuestUser();
        $user             = PhocaUser::getUser();
        $params           = $app->getParams();
        $msgSuffix        = '<span id="ph-msg-ns" class="ph-hidden"></span>';
        $guest_checkout   = $params->get('guest_checkout', 0);
        $enable_coupons   = $params->get('enable_coupons', 2);


        // Coupons disabled
        if ($enable_coupons == 0 && $item['phcoupon'] !== '') {
            $app->enqueueMessage(Text::_('COM_PHOCACART_APPLYING_COUPONS_IS_DISABLED'), 'error');
            $app->redirect(base64_decode($item['return']));
        }


        // Cupon only allowed for logged in users or guest checkout
        // Guest Checkout is still not enabled so we have message for a) not logged in users or b) not started guest checkout users
        if ($enable_coupons == 2 && $item['phcoupon'] !== '') {
            if (!$guest) {
                if ((int)$user->id < 1) {
                    if ($guest_checkout == 1) {
                        $app->enqueueMessage(Text::_('COM_PHOCACART_PLEASE_LOG_IN_OR_ENABLE_GUEST_CHECKOUT_TO_APPLY_COUPON_FIRST'), 'error');
                    } else {
                        $app->enqueueMessage(Text::_('COM_PHOCACART_PLEASE_LOG_IN_TO_APPLY_COUPON_FIRST'), 'error');
                    }
                    $app->redirect(base64_decode($item['return']));
                }
            }
        }

        $couponId = $this->getCouponIdByCouponCode($item['phcoupon']);

        $msgError = 0;
        if ($couponId === -2) {
            // Coupon code is empty which means we remove the coupon code
            $couponMessage = Text::_('COM_PHOCACART_COUPON_NOT_SET');
            $couponId      = 0;
        } else if (!$couponId) {
            // Coupon code just not valid
            $couponMessage = Text::_('COM_PHOCACART_COUPON_INVALID_EXPIRED_REACHED_USAGE_LIMIT');
            $couponId      = 0;
            $msgError      = 1;
        } else {
            // Coupon code successfuly tested
            $couponMessage = Text::_('COM_PHOCACART_COUPON_ADDED');
        }


        $model = $this->getModel('checkout');

        if ($guest) {
            // 1) GUEST
            // Guest enabled
            if (!$model->saveCouponGuest($couponId)) {
                $msg = $couponMessage != '' ? $couponMessage : Text::_('COM_PHOCACART_ERROR_DATA_NOT_STORED');
                $app->enqueueMessage($msg . $msgSuffix, 'error');

            } else {
                $msg = $couponMessage != '' ? $couponMessage : Text::_('COM_PHOCACART_SUCCESS_DATA_STORED');

                $app->enqueueMessage($msg, 'message');
            }
        } else if ((int)$user->id < 1) {

            // 2) PRE-GUEST/PRE-LOGIN - NOT LOGGED IN OR STILL NOT ENABLED GUEST CHECKOUT
            // Guest not enabled yet MOVECOUPON
            if (!$model->saveCouponGuest($couponId)) {
                $msg = $couponMessage != '' ? $couponMessage : Text::_('COM_PHOCACART_ERROR_DATA_NOT_STORED');
                $app->enqueueMessage($msg . $msgSuffix, 'error');

            } else {
                $msg = $couponMessage != '' ? $couponMessage : Text::_('COM_PHOCACART_SUCCESS_DATA_STORED');
                if ($msgError == 1) {
                    $app->enqueueMessage($msg . $msgSuffix, 'error');
                } else {
                    $app->enqueueMessage($msg, 'message');
                }

            }

        } else {

            // 3) LOGGED IN USER
            if (!$model->saveCoupon($couponId)) {
                $msg = $couponMessage != '' ? $couponMessage : Text::_('COM_PHOCACART_ERROR_DATA_NOT_STORED');
                $app->enqueueMessage($msg . $msgSuffix, 'error');
            } else {
                $msg = $couponMessage != '' ? $couponMessage : Text::_('COM_PHOCACART_SUCCESS_DATA_STORED');
                if ($msgError == 1) {
                    $app->enqueueMessage($msg . $msgSuffix, 'error');
                } else {
                    $app->enqueueMessage($msg, 'message');
                }
            }
        }

        $app->redirect(base64_decode($item['return']));
    }

    /*
     * return:
     * couponId = -2 (couponId = '') ... coupon code is empty, e.g. when removing it (we use not dynamic variable)
     * couponId = 0 ... coupon code is not valid
     * couponId > 0 ... coupon code is valid
     */


    public function getCouponIdByCouponCode($code) {
        return (new CheckoutActionService())->getCouponIdByCouponCode((string) $code);
    }


    public function saverewardpoints() {


        Session::checkToken() or jexit('Invalid Token');
        $app              = Factory::getApplication();
        $item             = [];
        $item['return']   = $this->input->get('return', '', 'string');
        $item['phreward'] = $this->input->get('phreward', '', 'int');
        $guest            = UserGuestuser::getGuestUser();
        //$user 	                = PhocaUser::getUser();
        //$params 					= $app->getParams();
        $msgSuffix = '<span id="ph-msg-ns" class="ph-hidden"></span>';


        // Reward Points
        $rewards = $this->getRewardPointsByRewardPointsCode($item['phreward']);

        if ($rewards['used'] === false) {
            $rewardMessage = Text::_('COM_PHOCACART_REWARD_POINTS_NOT_ADDED');
        } else {

            if ($rewards['used'] === 0) {
                $rewardMessage = Text::_('COM_PHOCACART_REWARD_POINTS_REMOVED');
            } else {
                $rewardMessage = Text::_('COM_PHOCACART_REWARD_POINTS_ADDED');
            }

        }

        $model = $this->getModel('checkout');

        if ($guest) {

        } else {

            if (!$model->saveRewardPoints($rewards['used'])) {
                $msg = $rewardMessage != '' ? $rewardMessage : Text::_('COM_PHOCACART_ERROR_DATA_NOT_STORED');
                $app->enqueueMessage($msg . $msgSuffix, 'error');
            } else {
                $msg = $rewardMessage != '' ? $rewardMessage : Text::_('COM_PHOCACART_SUCCESS_DATA_STORED');
                $app->enqueueMessage($msg, 'message');
            }
        }

        $app->redirect(base64_decode($item['return']));
    }


    public function getRewardPointsByRewardPointsCode($points) {
        return (new CheckoutActionService())->getRewardPointsByRewardPointsCode($points);
    }



    /*
     * Update or delete from cart
     */
    public function update() {

        Session::checkToken() or jexit('Invalid Token');
        $app              = Factory::getApplication();
        $item             = [];
        $item['id']       = $this->input->get('id', 0, 'int');
        $item['catid']    = $this->input->get('catid', 0, 'int');
        $item['idkey']    = $this->input->get('idkey', '', 'string');
        $item['quantity'] = $this->input->get('quantity', 0, 'int');
        $item['return']   = $this->input->get('return', '', 'string');
        $item['action']   = $this->input->get('action', '', 'string');
        $msgSuffix        = '<span id="ph-msg-ns" class="ph-hidden"></span>';



        $rights                           = new AccessRights();
        $itemProduct                      = Product::getProduct($item['id'], $item['catid']);
        $this->t['can_display_addtocart'] = $rights->canDisplayAddtocartAdvanced($itemProduct);


        if (!$this->t['can_display_addtocart']) {
            $app->enqueueMessage(Text::_('COM_PHOCACART_ERROR_NOT_ALLOWED_TO_ADD_PRODUCTS_TO_SHOPPING_CART'), 'error');
            $app->redirect(base64_decode($item['return']));
        }

        if ((int)$item['idkey'] != '' && $item['action'] != '') {

            $cart = new Cart();
            if ($item['action'] == 'delete') {
                $updated = $cart->updateItemsFromCheckout($item['idkey'], 0);
                if ($updated) {
                    $app->enqueueMessage(Text::_('COM_PHOCACART_PRODUCT_REMOVED_FROM_SHOPPING_CART') . $msgSuffix, 'message');
                } else {
                    $app->enqueueMessage(Text::_('COM_PHOCACART_ERROR_PRODUCT_NOT_REMOVED_FROM_SHOPPING_CART') . $msgSuffix, 'error');
                }
            } else {// update
                $updated = $cart->updateItemsFromCheckout($item['idkey'], (int)$item['quantity']);
                if ($updated) {
                    $app->enqueueMessage(Text::_('COM_PHOCACART_PRODUCT_QUANTITY_UPDATED') . $msgSuffix, 'message');
                } else {
                    $app->enqueueMessage(Text::_('COM_PHOCACART_ERROR_PRODUCT_QUANTITY_NOT_UPDATED') . $msgSuffix, 'error');
                }
            }
        }

        //$app->redirect(Route::_('index.php?option=com_phocacart&view=checkout'));
        $app->redirect(base64_decode($item['return']));
    }
    /*
     public function saveshipping() {

        Session::checkToken() or jexit( 'Invalid Token' );
        $app					= Factory::getApplication();
        $item					= [];
        $item['return']			= $this->input->get( 'return', '', 'string'  );
        $item['phshippingopt']	= $this->input->get( 'phshippingopt', array(), 'array'  );


        if(!empty($item['phshippingopt']) && isset($item['phshippingopt'][0]) && (int)$item['phshippingopt'][0] > 0) {

            $model 	= $this->getModel('checkout');
            if(!$model->saveShipping((int)$item['phshippingopt'][0])) {
                $msg = Text::_('COM_PHOCACART_ERROR_DATA_NOT_STORED');
                $app->enqueueMessage($msg, 'error');
            } else {
                $msg = Text::_('COM_PHOCACART_SUCCESS_DATA_STORED');
                $app->enqueueMessage($msg, 'message');
            }

        } else {
            $app->enqueueMessage(Text::_('COM_PHOCACART_NO_SHIPPING_METHOD_SELECTED'), 'error');
        }
        $app->redirect(base64_decode($item['return']));
    }
    */
    /*
     * Make an order
     */

    public function order() {

        Session::checkToken() or jexit('Invalid Token');

        /** @var CMSWebApplicationInterface $app */
$app = Factory::getApplication();
        $pC                                = Utils::getComponentParameters();
        $display_checkout_privacy_checkbox = $pC->get('display_checkout_privacy_checkbox', 0);
        $display_checkout_toc_checkbox     = $pC->get('display_checkout_toc_checkbox', 2);
        $display_checkout_digital_waiver_checkbox     = $pC->get('display_checkout_digital_waiver_checkbox', 0);
        $display_checkout_digital_waiver_condition  = $pC->get('display_checkout_digital_waiver_condition', 2);


        $item                  = [];
        $item['return']        = $this->input->get('return', '', 'string');
        $item['phcheckouttac'] = $this->input->get('phcheckouttac', false, 'string');
        $item['phcheckoutdw'] = $this->input->get('phcheckoutdw', false, 'string');
        $item['privacy']       = $this->input->get('privacy', false, 'string');
        $item['newsletter']    = $this->input->get('newsletter', false, 'string');
        $item['phcomment']     = $this->input->get('phcomment', '', 'string');
        $msgSuffix             = '<span id="ph-msg-ns" class="ph-hidden"></span>';

        $item['privacy']       = $item['privacy'] ? 1 : 0;
        $item['phcheckouttac'] = $item['phcheckouttac'] ? 1 : 0;
        $item['newsletter']    = $item['newsletter'] ? 1 : 0;
        $item['phcheckoutdw']       = $item['phcheckoutdw'] ? 1 : 0;

        // Defense in depth: also block final order placement for a guest with
        // a subscription product in the cart, in case guest status was set via
        // 'guest_checkout_auto_enable' rather than the explicit setguest() task.
        if (UserGuestuser::getGuestUser()) {
            $cartCheck = new Cart();
            $cartCheck->setFullItems();
            if ($cartCheck->hasSubscriptionProduct()) {
                $app->enqueueMessage(
                    Text::_('COM_PHOCACART_ERROR_GUEST_CHECKOUT_NOT_ALLOWED_SUBSCRIPTION') . $msgSuffix,
                    'error'
                );
                $app->redirect(base64_decode($item['return']));
                return false;
            }
            unset($cartCheck);
        }


        if ($display_checkout_privacy_checkbox == 2 && $item['privacy'] == 0) {
            $msg = Text::_('COM_PHOCACART_ERROR_YOU_NEED_TO_AGREE_TO_PRIVACY_TERMS_AND_CONDITIONS');
            $app->enqueueMessage($msg . $msgSuffix, 'error');
            $app->redirect(base64_decode($item['return']));
            return false;

        }

        if ($display_checkout_digital_waiver_checkbox == 2 && $item['phcheckoutdw'] == 0) {

            // Digital Waiver
            $displayCheckoutDigitalWaiverCheckbox = $display_checkout_digital_waiver_checkbox;
            if($display_checkout_digital_waiver_condition == 1) {
                // Always display
                $displayCheckoutDigitalWaiverCheckbox = 1;
            } else if($display_checkout_digital_waiver_condition == 2) {
                // All digital

                // We only need partial information from cart
                $cart = new CartRendercheckout();
                $cart->setFullItems();
                $total = $cart->getTotal();
                // Is there even a shipping or payment (or is active based on criterias)
                if (isset($total[0]['countdigitalproducts']) && (int)$total[0]['countdigitalproducts'] > 0
                && isset($total[0]['countallproducts']) && (int)$total[0]['countallproducts'] > 0
                && (int)$total[0]['countdigitalproducts'] == (int)$total[0]['countallproducts']) {
                    $displayCheckoutDigitalWaiverCheckbox = 1;
                } else {
                    $displayCheckoutDigitalWaiverCheckbox = 0;
                }
            } else if($display_checkout_digital_waiver_condition == 3) {
                // Any digital

                // We only need partial information from cart
                $cart = new CartRendercheckout();
                $cart->setFullItems();
                $total = $cart->getTotal();

                if (isset($total[0]['countdigitalproductscomplete']) && (int)$total[0]['countdigitalproductscomplete'] > 0) {
                    $displayCheckoutDigitalWaiverCheckbox = 1;
                } else {
                    $displayCheckoutDigitalWaiverCheckbox = 0;
                }
            }

            if ($displayCheckoutDigitalWaiverCheckbox > 0) {
                $msg = Text::_('COM_PHOCACART_ERROR_YOU_NEED_TO_AGREE_TO_DIGITAL_WAIVERxxx');
                $app->enqueueMessage($msg . $msgSuffix, 'error');
                $app->redirect(base64_decode($item['return']));
                return false;
            }

        }

        if ($display_checkout_toc_checkbox == 2 && $item['phcheckouttac'] == 0) {
            $msg = Text::_('COM_PHOCACART_ERROR_YOU_NEED_TO_AGREE_TO_TERMS_AND_CONDITIONS');
            $app->enqueueMessage($msg . $msgSuffix, 'error');
            $app->redirect(base64_decode($item['return']));
            return false;
        }


        $order     = new Order();
        $orderMade = $order->saveOrderMain($item);


        if (!$orderMade) {
            $msg = '';
            if (!Utils::issetMessage()) {
                $msg = Text::_('COM_PHOCACART_ORDER_ERROR_PROCESSING');
            }
            $app->enqueueMessage($msg . $msgSuffix, 'error');
            $app->redirect(base64_decode($item['return']));
            return true;
        } else {

            // Lets decide Payment plugin if the cart will be emptied or not
            $cart           = new Cart();
            $paymentMethod 	= $cart->getPaymentMethod();
            $pluginData     = [];
            $pluginData['emptycart'] = true;
            if (isset($paymentMethod['id']) && (int)$paymentMethod['id'] > 0) {

                $payment		= new Payment();
                $paymentO       = $payment->getPaymentMethod((int)$paymentMethod['id']);

                if (isset($paymentO->method)) {
                    $proceed 					= '';
                    EventDispatcher::dispatch(new Event\Payment\BeforeEmptyCartAfterOrder($proceed, $pluginData, $pC, $paymentO->params, $order, [
                      'pluginname' 	=> $paymentO->method,
                    ]));
                }
            }

            if ($pluginData['emptycart'] === true) {
                $cart->emptyCart();
                UserGuestuser::cancelGuestUser();
            }



            $action     = $order->getActionAfterOrder(); // Which action should be done
            $message    = $order->getMessageAfterOrder();// Custom message by payment plugin Payment/Download, Payment/No Download ...
            $dataOrder  = $order->getDataAfterOrder();// Order ID, Token, payment ID, shipping ID ... different data for info view

            $session = Factory::getSession();
            if ($action == 4 || $action == 3) {
                // Ordered OK, but now we proceed to payment
                $session->set('infoaction', $action, 'phocaCart');
                $session->set('infomessage', $message, 'phocaCart');
                $session->set('infodata', $dataOrder, 'phocaCart');
                $app->redirect(Route::_(PhocaRoute::getPaymentRoute(), false));
                return true;
                // This message should stay
                // when order - the message is created
                // when payment - the message stays unchanged
                // after payment - it will be redirected to info view and there the message will be displayed and then deleted

            } else {
                // Ordered OK, but the payment method does not have any instruction to proceed to payment (e.g. cash on delivery)
                //$msg = Text::_('COM_PHOCACART_ORDER_SUCCESSFULLY_PROCESSED');
                // We produce not message but we redirect to specific view with message and additional instructions
                //$app->enqueueMessage($msg, 'message');

                $session->set('infoaction', $action, 'phocaCart');
                $session->set('infomessage', $message, 'phocaCart');
                $session->set('infodata', $dataOrder, 'phocaCart');
                $app->redirect(Route::_(PhocaRoute::getInfoRoute(), false));
                return true;
            }
        }


    }

    public function setguest() {

        Session::checkToken() or jexit('Invalid Token');
        $app            = Factory::getApplication();
        $item           = [];
        $item['id']     = $this->input->get('id', 0, 'int');
        $item['return'] = $this->input->get('return', '', 'string');
        $msgSuffix      = '<span id="ph-msg-ns" class="ph-hidden"></span>';


        // Block enabling guest checkout if the cart contains a subscription
        // product - a subscription must be tied to a registered user account.
        if ((int)$item['id'] == 1) {
            $cart = new Cart();
            $cart->setFullItems();
            if ($cart->hasSubscriptionProduct()) {
                $app->enqueueMessage(
                    Text::_('COM_PHOCACART_ERROR_GUEST_CHECKOUT_NOT_ALLOWED_SUBSCRIPTION') . $msgSuffix,
                    'error'
                );
                $app->redirect(base64_decode($item['return']));
                return false;
            }
        }


        //$guest = new UserGuestuser();
        //$set = $guest->setGuestUser((int)$item['id']);
        $set = UserGuestuser::setGuestUser((int)$item['id']);
        if ((int)$item['id'] == 1) {
            if ($set) {
                $app->enqueueMessage(Text::_('COM_PHOCACART_YOU_PROCEEDING_GUEST_CHECKOUT') . $msgSuffix, 'message');
            } else {
                $app->enqueueMessage(Text::_('COM_PHOCACART_ERROR_DURING_PROCEEDING_GUESTBOOK_CHECKOUT') . $msgSuffix, 'error');
            }
        } else {
            if ($set) {
                $app->enqueueMessage(Text::_('COM_PHOCACART_GUEST_CHECKOUT_CANCELED') . $msgSuffix, 'message');
            } else {
                $app->enqueueMessage(Text::_('COM_PHOCACART_ERROR_DURING_CANCELING_GUESTBOOK_CHECKOUT') . $msgSuffix, 'error');
            }
        }
        //$app->redirect(Route::_('index.php?option=com_phocacart&view=checkout'));
        $app->redirect(base64_decode($item['return']));

    }
    /*
    public function compareadd() {

        Session::checkToken() or jexit( 'Invalid Token' );
        $app				= Factory::getApplication();
        $item				= [];
        $item['id']			= $this->input->get( 'id', 0, 'int' );
        $item['return']		= $this->input->get( 'return', '', 'string'  );

        $compare	= new Compare();
        $added	= $compare->addItem((int)$item['id']);
        if ($added) {
            $app->enqueueMessage(Text::_('COM_PHOCACART_PRODUCT_ADDED_TO_COMPARISON_LIST'), 'message');
        } else {
            $app->enqueueMessage(Text::_('COM_PHOCACART_PRODUCT_NOT_ADDED_TO_COMPARISON_LIST'), 'error');
        }
        //$app->redirect(Route::_('index.php?option=com_phocacart&view=checkout'));
        $app->redirect(base64_decode($item['return']));
    }

        public function compareremove() {

        Session::checkToken() or jexit( 'Invalid Token' );
        $app				= Factory::getApplication();
        $item				= [];
        $item['id']			= $this->input->get( 'id', 0, 'int' );
        $item['return']		= $this->input->get( 'return', '', 'string'  );

        $compare	= new Compare();
        $added	= $compare->removeItem((int)$item['id']);
        if ($added) {
            $app->enqueueMessage(Text::_('COM_PHOCACART_PRODUCT_REMOVED_FROM_COMPARISON_LIST'), 'message');
        } else {
            $app->enqueueMessage(Text::_('COM_PHOCACART_PRODUCT_NOT_REMOVED_FROM_COMPARISON_LIST'), 'error');
        }
        //$app->redirect(Route::_('index.php?option=com_phocacart&view=checkout'));
        $app->redirect(base64_decode($item['return']));
    }*/

}

?>
