<?php
/* @package Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */
defined('_JEXEC') or die();

use Phoca\Component\Phocacart\Administrator\Render\RenderFront;
use Phoca\Component\Phocacart\Administrator\Utils\UtilsInfo;
use Joomla\CMS\Language\Text;
use Phoca\Component\Phocacart\Administrator\Dispatcher\EventDispatcher;
use Phoca\Component\Phocacart\Administrator\Event;

$classByTaxPlugin = '';
$results = EventDispatcher::dispatch(new Event\Tax\StartCheckoutView('com_phocacart.checkout', $this->data));
Text::script('COM_PHOCACART_CLOSE');
if (!empty($results)) {
    foreach ($results as $result) {
        if ($result !== false && !empty($result['checkout_class'])) {
            $classByTaxPlugin .= ' ' . $result['checkout_class'];
        }
    }
}

$stickySummaryClass = (int) $this->p->get('opc_show_cart_sticky', 1) === 1 ? ' ph-opc-summary-sticky' : '';
$stickySummaryTop = max(0, (int) $this->p->get('opc_cart_sticky_top', 24));
$layoutClass = $this->s['c']['row'] . ' ph-opc-grid';
$mainColumnClass = $this->s['c']['col.xs12.sm12.md7'] . ' ph-opc-main';
$sidebarColumnClass = $this->s['c']['col.xs12.sm12.md5'] . ' ph-opc-sidebar';
$cartEmpty = !empty($this->t['cartempty']);
$shippingNotRequired = !$cartEmpty && (int) ($this->a->shippingnotused ?? 0) === 1;
$paymentNotRequired = !$cartEmpty && (int) ($this->a->paymentnotused ?? 0) === 1;
$loginComplete = in_array((int) ($this->a->login ?? 0), [1, 2], true);
$addressReady = $loginComplete
    && (int) ($this->a->addressadded ?? 0) === 1
    && (int) ($this->a->addressedit ?? 0) === 0;
$shippingReady = (int) ($this->a->shippingnotused ?? 0) === 1
    || ((int) ($this->a->shippingadded ?? 0) === 1 && (int) ($this->a->shippingedit ?? 0) === 0);
$renderPrerequisite = static function (string $title, string $message): void {
    echo '<div class="ph-box-header">' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</div>';
    echo '<p class="ph-opc-prerequisite">' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</p>';
};

echo '<div id="ph-pc-checkout-box" class="pc-view pc-checkout-view phCheckoutOnePage ph-opc-container' . $this->p->get('pageclass_sfx') . $this->t['tax_calculation_class'] . $classByTaxPlugin . '" data-ph-opc="1" data-ph-opc-ajax-login="' . (int) $this->p->get('opc_ajax_login', 0) . '" data-ph-opc-no-payment-message="' . htmlspecialchars(Text::_('COM_PHOCACART_NO_PAYMENT_METHOD_SELECTED'), ENT_QUOTES, 'UTF-8') . '">';
echo RenderFront::renderHeader([Text::_('COM_PHOCACART_CHECKOUT')]);

if (!empty($this->t['checkout_desc'])) {
    echo '<div class="ph-desc">' . $this->t['checkout_desc'] . '</div>';
}

echo '<div id="phOpcMessages" class="ph-opc-messages" role="status" aria-live="polite" aria-atomic="true"></div>';
echo '<div class="' . $layoutClass . '">';
echo '<div class="' . $mainColumnClass . '">';

echo '<section class="ph-opc-section" data-ph-opc-section="login">';
echo $this->loadTemplate('login');
echo $this->t['event']->onCheckoutAfterLogin;
echo '</section>';

echo '<section class="ph-opc-section" data-ph-opc-section="address">';
if ($loginComplete) {
    echo $this->loadTemplate('address');
} else {
    $renderPrerequisite(
        Text::_('COM_PHOCACART_BILLING_AND_SHIPPING_ADDRESS'),
        Text::_('COM_PHOCACART_OPC_LOGIN_OR_GUEST_CHECKOUT_TO_CONTINUE')
    );
}
echo $this->t['event']->onCheckoutAfterAddress;
echo '</section>';

echo '<section class="ph-opc-section' . ($shippingNotRequired ? ' ph-opc-shipping-not-required' : '') . '" data-ph-opc-section="shipping">';
if ($cartEmpty) {
    $renderPrerequisite(
        Text::_('COM_PHOCACART_SHIPPING_METHODS'),
        Text::_('COM_PHOCACART_OPC_ADD_PRODUCTS_TO_SEE_METHODS')
    );
} elseif ($shippingNotRequired) {
    $renderPrerequisite(
        Text::_('COM_PHOCACART_SHIPPING_METHODS'),
        Text::_('COM_PHOCACART_OPC_SHIPPING_NOT_REQUIRED')
    );
} elseif (!$addressReady) {
    $renderPrerequisite(
        Text::_('COM_PHOCACART_SHIPPING_METHODS'),
        Text::_('COM_PHOCACART_OPC_COMPLETE_CHECKOUT_TO_SHOW_CONFIRMATION')
    );
} elseif ((int) ($this->a->shippingedit ?? 0) === 1 && empty($this->t['shippingmethods'])) {
    $renderPrerequisite(
        Text::_('COM_PHOCACART_SHIPPING_METHODS'),
        Text::_('COM_PHOCACART_NO_SHIPPING_METHOD_FOUND')
    );
} else {
    echo $this->loadTemplate('shipping');
}
echo $this->t['event']->onCheckoutAfterShipping;
echo '</section>';

echo '<section class="ph-opc-section' . ($paymentNotRequired ? ' ph-opc-payment-not-required' : '') . '" data-ph-opc-section="payment">';
if ($cartEmpty) {
    $renderPrerequisite(
        Text::_('COM_PHOCACART_PAYMENT_METHODS'),
        Text::_('COM_PHOCACART_OPC_ADD_PRODUCTS_TO_SEE_METHODS')
    );
} elseif ($paymentNotRequired) {
    $renderPrerequisite(
        Text::_('COM_PHOCACART_PAYMENT_METHODS'),
        Text::_('COM_PHOCACART_OPC_PAYMENT_NOT_REQUIRED')
    );
} elseif (!$addressReady) {
    $renderPrerequisite(
        Text::_('COM_PHOCACART_PAYMENT_METHODS'),
        Text::_('COM_PHOCACART_OPC_COMPLETE_CHECKOUT_TO_SHOW_CONFIRMATION')
    );
} elseif ((int) ($this->a->paymentedit ?? 0) === 1 && empty($this->t['paymentmethods'])) {
    $renderPrerequisite(
        Text::_('COM_PHOCACART_PAYMENT_METHODS'),
        Text::_('COM_PHOCACART_NO_PAYMENT_METHOD_FOUND')
    );
} else {
    if (!$shippingReady) {
        echo '<p class="ph-opc-prerequisite">' . Text::_('COM_PHOCACART_OPC_COMPLETE_CHECKOUT_TO_SHOW_CONFIRMATION') . '</p>';
    }
    echo $this->loadTemplate('payment');
}
echo $this->t['event']->onCheckoutAfterPayment;
echo '</section>';

echo '<section class="ph-opc-section" data-ph-opc-section="confirm">';
if (!$cartEmpty && (!empty($this->t['opc_confirm_visible']) || ($this->a->confirm ?? 0) == 1)) {
    echo $this->loadTemplate('confirm');
} elseif ($cartEmpty) {
    $renderPrerequisite(
        Text::_('COM_PHOCACART_CONFIRM_ORDER'),
        Text::_('COM_PHOCACART_OPC_ADD_PRODUCTS_TO_PLACE_ORDER')
    );
} else {
    echo '<p class="ph-opc-prerequisite">' . Text::_('COM_PHOCACART_OPC_COMPLETE_CHECKOUT_TO_SHOW_CONFIRMATION') . '</p>';
}
echo $this->t['event']->onCheckoutAfterConfirm;
echo '</section>';

echo '</div>';
echo '<aside class="' . $sidebarColumnClass . '">';
echo '<div class="ph-opc-summary' . $stickySummaryClass . '" style="--ph-opc-sticky-top: ' . $stickySummaryTop . 'px">';

echo '<section class="ph-opc-section" data-ph-opc-section="cart">';
echo $this->loadTemplate('cart');
echo $this->t['event']->onCheckoutAfterCart;
echo '</section>';

if ($this->t['enable_coupons'] > 0 && $this->t['display_apply_coupon_form'] != 1) {
    $couponAllowed = $this->t['enable_coupons'] == 1 || ($this->t['enable_coupons'] == 2 && ($this->a->login == 1 || $this->a->login == 2));
    if ($couponAllowed) {
        echo '<section class="ph-opc-section" data-ph-opc-section="coupon">';
        echo $this->loadTemplate('coupon');
        echo '</section>';
    }
}

if ($this->t['enable_rewards'] > 0 && $this->t['display_apply_reward_points_form'] != 1) {
    echo '<section class="ph-opc-section" data-ph-opc-section="rewardpoints">';
    echo $this->loadTemplate('rewardpoints');
    echo '</section>';
}

echo '</div>';
echo '</aside>';
echo '</div>';
echo '</div>';

echo '<div id="phContainer"></div>';
echo '<div>&nbsp;</div>';
echo UtilsInfo::getInfo();
