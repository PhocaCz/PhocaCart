<?php
/* @package Joomla
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */
namespace Phoca\Component\Phocacart\Site\Service;

defined('_JEXEC') or die();

use Phoca\Component\Phocacart\Administrator\Payment\Payment;
use Phoca\Component\Phocacart\Administrator\Shipping\Shipping;
use Phoca\Component\Phocacart\Administrator\Currency\Currency;
use Phoca\Component\Phocacart\Administrator\User\User as PhocaUser;
use Phoca\Component\Phocacart\Administrator\User\UserGuestuser;

/**
 * Resolves the final checkout section state after shipping and payment checks.
 */
class CheckoutStateService
{
	/**
	 * Return checkout fragments affected by a completed OPC action.
	 *
	 * @param   string  $action  Action identifier.
	 *
	 * @return string[]
	 */
	public function getOpcAffectedSections(string $action): array
	{
		$dependencies = [
			'login' => ['login', 'address', 'shipping', 'payment', 'coupon', 'rewardpoints', 'cart', 'confirm'],
			'guest' => ['login', 'address', 'shipping', 'payment', 'coupon', 'rewardpoints', 'cart', 'confirm'],
			'cart' => ['cart', 'shipping', 'payment', 'coupon', 'rewardpoints', 'confirm'],
			'address' => ['address', 'shipping', 'payment', 'cart', 'confirm'],
			'shipping' => ['shipping', 'payment', 'cart', 'confirm'],
			'payment' => ['payment', 'cart', 'confirm'],
			'coupon' => ['coupon', 'cart', 'shipping', 'payment', 'confirm'],
			'rewardpoints' => ['rewardpoints', 'cart', 'shipping', 'payment', 'confirm'],
		];

		return $dependencies[$action] ?? [];
	}

    /**
     * Build the shipping rule flags from the current cart total.
     *
     * @param   array  $total  Cart total rows.
     *
     * @return array
     */
    public function getShippingOptions(array $total): array
    {
        $totalRow = $total[0] ?? [];

        return [
            'all_digital_products' => isset($totalRow['countdigitalproducts'], $totalRow['countallproducts'])
                && (int) $totalRow['countdigitalproducts'] == $totalRow['countallproducts'] ? 1 : 0,
            'all_digital_products_complete' => isset($totalRow['countdigitalproductscomplete'])
                && (int) $totalRow['countdigitalproductscomplete'] == $totalRow['countdigitalproductscomplete'] ? 1 : 0,
            'all_booking_products' => isset($totalRow['countbookingproducts'], $totalRow['countallproducts'])
                && (int) $totalRow['countbookingproducts'] == $totalRow['countallproducts'] ? 1 : 0,
            'all_subscription_products' => isset($totalRow['countsubscriptionproducts'], $totalRow['countallproducts'])
                && (int) $totalRow['countsubscriptionproducts'] == $totalRow['countallproducts'] ? 1 : 0,
        ];
    }

    /**
     * Determine whether shipping is unused for the current cart total.
     *
     * @param   array  $total  Cart total rows.
     *
     * @return bool
     */
    public function isShippingNotUsed(array $total): bool
    {
        return Shipping::isShippingNotUsed($this->getShippingOptions($total));
    }

    /**
     * Determine whether payment is unused for the current cart total.
     *
     * @param   array  $total  Cart total rows.
     *
     * @return bool
     */
    public function isPaymentNotUsed(array $total): bool
    {
        $totalRow = $total[0] ?? [];
        $paymentOptions = [
            'order_amount_zero' => ($totalRow['brutto'] ?? 0) == 0 && ($totalRow['netto'] ?? 0) == 0 ? 1 : 0,
        ];

        return Payment::isPaymentNotUsed($paymentOptions);
    }

    /**
     * Load and resolve the billing and shipping address state for checkout.
     *
     * @param   object    $access       Checkout access and state flags.
     * @param   array     $templateData Checkout template data, updated by reference.
     * @param   object    $user         Current user.
     * @param   callable  $getModelData Callback that loads data from the view model.
     * @param   int       $addressEdit  Whether the address edit mode was requested.
     * @param   string    $scrollTo     Current scroll target.
     *
     * @return array
     */
    public function buildAddressState(
        object $access,
        array &$templateData,
        object $user,
        callable $getModelData,
        int $addressEdit,
        string $scrollTo,
        bool $loadEditData = false
    ): array {
        $templateData['dataaddressoutput'] = [];
        $access->addressedit = $addressEdit;
        $addressState = ['fields' => null, 'scrollTo' => $scrollTo];

        if ($access->login == 2) {
            $addressState['fields'] = $getModelData('FieldsGuest');

            if ($access->addressedit == 0) {
                $addressState['data'] = $getModelData('DataGuest');
                $templateData['dataaddressoutput'] = PhocaUser::getAddressDataOutput(
                    $addressState['data'],
                    $addressState['fields']['array'],
                    $user,
                    1
                );
            }

            $access->addressadded = isset($templateData['dataaddressoutput']['filled'])
                && $templateData['dataaddressoutput']['filled'] == 1 ? 1 : 0;

            if ($access->addressadded == 0 || $access->addressedit == 1) {
                $access->addressview = 0;
                $access->addressedit = 1;
                $addressState['scrollTo'] = 'phcheckoutaddressedit';
                $addressState['form'] = $getModelData('FormGuest');
                $templateData['dataaddressform'] = PhocaUser::getAddressDataForm(
                    $addressState['form'],
                    $addressState['fields']['array'],
                    '',
                    '',
                    '_phs',
                    1
                );
            }
        } else {
            $addressState['fields'] = $getModelData('Fields');

            if ($access->addressedit == 0) {
                $addressState['data'] = $getModelData('Data');
                $templateData['dataaddressoutput'] = PhocaUser::getAddressDataOutput(
                    $addressState['data'],
                    $addressState['fields']['array'],
                    $user
                );
            }

            $access->addressadded = isset($templateData['dataaddressoutput']['filled'])
                && $templateData['dataaddressoutput']['filled'] == 1 ? 1 : 0;

            if ($access->addressadded == 0 || $access->addressedit == 1) {
                $access->addressview = 0;
                $access->addressedit = 1;
                $addressState['form'] = $getModelData('Form');
                $templateData['dataaddressform'] = PhocaUser::getAddressDataForm(
                    $addressState['form'],
                    $addressState['fields']['array'],
                    $user
                );
                $addressState['scrollTo'] = 'phcheckoutaddressedit';
            }
        }

        if ($loadEditData && !isset($templateData['dataaddressform']) && isset($addressState['fields']['array'])) {
            if ($access->login == 2) {
                $addressState['form'] = $getModelData('FormGuest');
                $templateData['dataaddressform'] = PhocaUser::getAddressDataForm(
                    $addressState['form'],
                    $addressState['fields']['array'],
                    '',
                    '',
                    '_phs',
                    1
                );
            } else {
                $addressState['form'] = $getModelData('Form');
                $templateData['dataaddressform'] = PhocaUser::getAddressDataForm(
                    $addressState['form'],
                    $addressState['fields']['array'],
                    $user
                );
            }
        }

        if ($access->addressadded == 1 && $access->addressedit == 0) {
            $access->addressview = 1;
            $addressState['scrollTo'] = 'phcheckoutaddressview';
        }

        return $addressState;
    }

    /**
     * Resolve the selected and available shipping method state.
     *
     * @param   object  $access       Checkout access and state flags.
     * @param   array   $templateData Checkout template data, updated by reference.
     * @param   object  $cart         Checkout cart renderer.
     * @param   object  $user         Current user.
     * @param   array   $total        Current cart totals.
     * @param   int     $shippingEdit Whether the shipping edit mode was requested.
     * @param   string  $scrollTo     Current scroll target.
     *
     * @return array
     */
    public function buildShippingState(
        object $access,
        array &$templateData,
        object $cart,
        object $user,
        array $total,
        int $shippingEdit,
        string $scrollTo,
        bool $keepOptionsOpen = false
    ): array {
        $shipping = new Shipping();
        $country = $shipping->getUserCountryShipping($templateData['dataaddressoutput']);
        $region  = $shipping->getUserRegionShipping($templateData['dataaddressoutput']);
        $zip     = $shipping->getUserZipShipping($templateData['dataaddressoutput']);
        $access->shippingadded = 0;
        $access->shippingedit = $shippingEdit;
        $shippingId = $cart->getShippingId();

        if (isset($shippingId) && (int) $shippingId > 0 && $access->shippingedit == 0) {
            $access->shippingadded = 1;
            $access->shippingview  = 1;
            $scrollTo = 'phcheckoutshippingview';
            $cart->addShippingCosts($shippingId);
            $templateData['shippingmethod'] = $cart->getShippingCosts();

            if ($templateData['automatic_shipping_method_setting'] == 1) {
                $templateData['shippingmethods'] = $shipping->getPossibleShippingMethods(
                    $total[0]['subtotalnetto'],
                    $total[0]['subtotalbrutto'],
                    $total[0]['quantity'],
                    $country,
                    $region,
                    $zip,
                    $total[0]['weight'],
                    $total[0]['length'],
                    $total[0]['width'],
                    $total[0]['height'],
                    0,
                    $shippingId
                );

                if (!empty($templateData['shippingmethods']) && count($templateData['shippingmethods']) == 1) {
                    $access->shippingdisplayeditbutton = 0;
                }
            }

            if ($templateData['shippingmethod'] == 0) {
                $access->shippingadded = 0;
                $access->shippingedit = 1;
                $shippingId = 0;
            }
        }

        if (($access->shippingedit == 1 || $access->shippingadded == 0)
            && $access->addressadded == 1
            && $access->addressedit == 0
            && $access->paymentedit == 0) {
            $access->shippingadded = 0;
            $access->shippingview  = 0;
            $access->shippingedit  = 1;
            $scrollTo = 'phcheckoutshippingedit';

            $cart->roundTotalAmount();
            $total = $cart->getTotal();

            $templateData['shippingmethods'] = $shipping->getPossibleShippingMethods(
                $total[0]['subtotalnetto'],
                $total[0]['subtotalbrutto'],
                $total[0]['quantity'],
                $country,
                $region,
                $zip,
                $total[0]['weight'],
                $total[0]['length'],
                $total[0]['width'],
                $total[0]['height'],
                0,
                $shippingId
            );

            if (!empty($templateData['shippingmethods'])
                && count($templateData['shippingmethods']) == 1
                && $templateData['automatic_shipping_method_setting'] == 1
                && isset($templateData['shippingmethods'][0]->id)
                && (int) $templateData['shippingmethods'][0]->id > 0
                && !$this->isShippingNotUsed($total)) {
                $shippingMethodId = (int) $templateData['shippingmethods'][0]->id;
                $shippingStored = 0;

                if ($access->login == 1 && isset($user->id) && $user->id > 0) {
                    if ($shipping->storeShippingRegistered($shippingMethodId, $user->id)) {
                        $shippingStored = 1;
                    }
                } elseif ($access->login == 2 && UserGuestuser::storeShipping($shippingMethodId)) {
                    $shippingStored = 1;
                }

                if ($shippingStored == 1) {
                    $cart->addShippingCosts($shippingMethodId);
                    $templateData['shippingmethod'] = $cart->getShippingCosts();
                    $access->shippingadded = 1;
                    $access->shippingview = 1;
                    $access->shippingedit = 0;
                    $access->shippingdisplayeditbutton = 0;
                    $scrollTo = 'phcheckoutpaymentedit';
                }
            }

            if (empty($templateData['shippingmethods']) && $templateData['skip_shipping_method'] == 3) {
                $access->shippingnotused = 1;
            }
        }

        if ($keepOptionsOpen && $access->addressadded == 1 && !$access->shippingnotused) {
            $cart->roundTotalAmount();
            $total = $cart->getTotal();
            $templateData['shippingmethods'] = $shipping->getPossibleShippingMethods(
                $total[0]['subtotalnetto'],
                $total[0]['subtotalbrutto'],
                $total[0]['quantity'],
                $country,
                $region,
                $zip,
                $total[0]['weight'],
                $total[0]['length'],
                $total[0]['width'],
                $total[0]['height'],
                0,
                $cart->getShippingId()
            );
        }

        return [
            'total'    => $total,
            'scrollTo' => $scrollTo,
        ];
    }

    /**
     * Resolve the selected and available payment method state.
     *
     * @param   object  $access       Checkout access and state flags.
     * @param   array   $templateData Checkout template data, updated by reference.
     * @param   object  $cart         Checkout cart renderer.
     * @param   object  $user         Current user.
     * @param   array   $total        Current cart totals.
     * @param   int     $paymentEdit  Whether the payment edit mode was requested.
     * @param   string  $scrollTo     Current scroll target.
     *
     * @return array
     */
    public function buildPaymentState(
        object $access,
        array &$templateData,
        object $cart,
        object $user,
        array $total,
        int $paymentEdit,
        string $scrollTo,
        bool $keepOptionsOpen = false
    ): array {
        $payment = new Payment();
        $country = $payment->getUserCountryPayment($templateData['dataaddressoutput']);
        $region  = $payment->getUserRegionPayment($templateData['dataaddressoutput']);
        $shippingReady = (($access->shippingadded ?? 0) == 1 && ($access->shippingedit ?? 0) == 0)
            || ($access->shippingnotused ?? 0) == 1;
        $currencyId = 0;
        $currency = Currency::getCurrency();

        if (isset($currency->id) && $currency->id > 0) {
            $currencyId = (int) $currency->id;
        }

        $access->paymentadded = 0;
        $access->paymentedit = $paymentEdit;
        $templateData['opc_payment_locked'] = $keepOptionsOpen && !$shippingReady;
        if ($templateData['opc_payment_locked']) {
            $access->paymentview = 0;
            $access->paymentedit = 1;
        }
        $templateData['paymentmethod'] = $cart->getPaymentMethod();
        $paymentMethodId = isset($templateData['paymentmethod']['id']) && (int) $templateData['paymentmethod']['id'] > 0
            ? (int) $templateData['paymentmethod']['id']
            : 0;

        if ($paymentMethodId > 0 && $access->paymentedit == 0 && $shippingReady) {
            $cart->addPaymentCosts($paymentMethodId);
            $templateData['paymentmethod'] = $cart->getPaymentCosts();
            $access->paymentadded = 1;
            $access->paymentview = 1;
            $scrollTo = 'phcheckoutpaymentview';

            if ($templateData['automatic_payment_method_setting'] == 1) {
                $shippingId = $cart->getShippingId();
                $templateData['paymentmethods'] = $payment->getPossiblePaymentMethods(
                    $total[0]['subtotalnetto'],
                    $total[0]['subtotalbrutto'],
                    $country,
                    $region,
                    $shippingId,
                    0,
                    $paymentMethodId,
                    $currencyId
                );

                if (!empty($templateData['paymentmethods']) && count($templateData['paymentmethods']) == 1) {
                    $access->paymentdisplayeditbutton = 0;
                }
            }

            if ($templateData['paymentmethod'] == 0) {
                $paymentMethodId = 0;
                $access->paymentadded = 0;
                $access->paymentedit = 1;
            }
        }

        if (($access->paymentedit == 1 || $access->paymentadded == 0)
            && $access->addressadded == 1
            && $access->addressedit == 0
            && (($access->shippingadded == 1 && $access->shippingedit == 0) || $access->shippingnotused == 1)) {
            $access->paymentadded = 0;
            $access->paymentview = 0;
            $access->paymentedit = 1;
            $scrollTo = 'phcheckoutpaymentedit';
            $shippingId = $cart->getShippingId();

            $cart->roundTotalAmount();
            $total = $cart->getTotal();

            $templateData['paymentmethods'] = $payment->getPossiblePaymentMethods(
                $total[0]['subtotalnetto'],
                $total[0]['subtotalbrutto'],
                $country,
                $region,
                $shippingId,
                0,
                $paymentMethodId,
                $currencyId
            );

            if (!empty($templateData['paymentmethods'])
                && count($templateData['paymentmethods']) == 1
                && $templateData['automatic_payment_method_setting'] == 1
                && isset($templateData['paymentmethods'][0]->id)
                && (int) $templateData['paymentmethods'][0]->id > 0) {
                $paymentMethodId = (int) $templateData['paymentmethods'][0]->id;
                $paymentStored = 0;

                if ($access->login == 1 && isset($user->id) && $user->id > 0) {
                    if ($payment->storePaymentRegistered($paymentMethodId, $user->id)) {
                        $paymentStored = 1;
                    }
                } elseif ($access->login == 2 && UserGuestuser::storePayment($paymentMethodId)) {
                    $paymentStored = 1;
                }

                if ($paymentStored == 1) {
                    $cart->addPaymentCosts($paymentMethodId);
                    $templateData['paymentmethod'] = $cart->getPaymentCosts();
                    $access->paymentadded = 1;
                    $access->paymentview = 1;
                    $access->paymentedit = 0;
                    $access->paymentdisplayeditbutton = 0;
                    $scrollTo = 'phcheckoutpaymentview';
                }
            }

            if (empty($templateData['paymentmethods']) && $templateData['skip_payment_method'] == 3) {
                $access->paymentnotused = true;
            }
        }

        if ($keepOptionsOpen && !$access->paymentnotused) {
            $cart->roundTotalAmount();
            $total = $cart->getTotal();
            $templateData['paymentmethods'] = $payment->getPossiblePaymentMethods(
                $total[0]['subtotalnetto'],
                $total[0]['subtotalbrutto'],
                $country,
                $region,
                $shippingReady ? $cart->getShippingId() : 0,
                0,
                $shippingReady ? $paymentMethodId : 0,
                $currencyId,
                !$shippingReady
            );
        }

        return [
            'total'    => $total,
            'scrollTo' => $scrollTo,
        ];
    }

    /**
     * Apply the final cart, shipping, payment, and confirmation state.
     *
     * @param   array   $state     Current checkout state flags.
     * @param   bool    $cartEmpty Whether the cart contains no items.
     * @param   string  $scrollTo  Current checkout scroll target.
     *
     * @return array{state: array, scrollTo: string}
     */
    public function resolveFinalState(array $state, bool $cartEmpty, string $scrollTo): array
    {
        if ($cartEmpty) {
            $state['shippingnotused'] = 1;
            $state['paymentnotused']  = 1;
            $state['confirm']         = 0;
        }

        if (($state['shippingnotused'] ?? 0) == 1) {
            $state['shippingview'] = 1;

            if ($scrollTo === 'phcheckoutshippingedit') {
                $scrollTo = '';
            }
        }

        if (($state['paymentnotused'] ?? 0) == 1) {
            $state['paymentview'] = 1;

            if ($scrollTo === 'phcheckoutpaymentedit') {
                $scrollTo = '';
            }
        }

        if (!$cartEmpty
            && in_array(($state['login'] ?? 0), [1, 2], true)
            && ($state['addressview'] ?? 0) == 1
            && ($state['shippingview'] ?? 0) == 1
            && ($state['paymentview'] ?? 0) == 1) {
            $state['confirm'] = 1;
        }

        return [
            'state'    => $state,
            'scrollTo' => $scrollTo,
        ];
    }
}
