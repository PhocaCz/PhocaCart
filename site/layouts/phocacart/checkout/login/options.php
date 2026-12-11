<?php
defined('_JEXEC') or die();
$t = $displayData['t'];
$s = $displayData['s'];
$a = $displayData['a'];
$u = $displayData['u'];
$data = $displayData['data'];
$cart = $displayData['cart'];


use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\FileLayout;
use Phoca\Component\Phocacart\Administrator\Render\RenderIcon;

$layoutStep = new FileLayout('phocacart.checkout.step', null, ['component' => 'com_phocacart']);
$layoutLogin = new FileLayout('user_login', null, ['component' => 'com_phocacart']);
$layoutRegister = new FileLayout('user_register', null, ['component' => 'com_phocacart']);
$headerData = [
    's'      => $s,
    'suffix' => $t['icon_suffix'],
    'number' => $t['nl'],
    'type'   => $t['checkout_icon_status'],
    'status' => 'pending',
];

$language = Factory::getLanguage();
$language->load('mod_login');

echo '<div class="ph-checkout-box-login ph-checkout-box-status-pending">';
echo $layoutStep->render($headerData + [
    'headerClass' => 'ph-checkout-box-header',
    'id'          => 'phcheckoutloginedit',
    'title'       => $t['nl'] . '. ' . Text::_('COM_PHOCACART_LOGIN_REGISTER'),
]);
echo '<div class="' . $s['c']['row'] . ' ph-checkout-box-action">';
echo '<div class="' . $s['c']['col.xs12.sm8.md8'] . ' ph-right-border">';
echo $layoutLogin->render(['s' => $s, 't' => $t]);
echo '</div>';
echo '<div class="' . $s['c']['col.xs12.sm4.md4'] . ' ph-left-border">';
echo $layoutRegister->render(['s' => $s, 't' => $t]);

if ($t['guest_checkout'] == 1) {
    echo '<div class="ph-box-header">' . Text::_('COM_PHOCACART_GUEST_CHECKOUT') . '</div>';
    echo '<form action="' . $t['linkcheckout'] . '" method="post" class="' . $s['c']['form-horizontal.form-validate'] . ' ph-checkout-add-guest" role="form" id="phCheckoutAddGuest">';
    echo '<button type="submit" tabindex="0" name="Submit" class="' . $s['c']['btn.btn-primary.btn-sm'] . ' ph-btn ph-checkout-btn-login">' . RenderIcon::icon($s['i']['user'], '', ' ') . Text::_('COM_PHOCACART_GUEST_CHECKOUT') . '</button>';
    echo '<input type="hidden" name="option" value="com_phocacart" />';
    echo '<input type="hidden" name="task" value="checkout.setguest" />';
    echo '<input type="hidden" name="id" value="1" />';
    echo '<input type="hidden" name="return" value="' . $t['actionbase64'] . '" />';
    echo HTMLHelper::_('form.token');
    echo '</form>';
}

echo '</div></div></div>';
