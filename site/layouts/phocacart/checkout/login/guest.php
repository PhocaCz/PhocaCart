<?php
defined('_JEXEC') or die();
$t = $displayData['t'];
$s = $displayData['s'];
$a = $displayData['a'];
$u = $displayData['u'];
$data = $displayData['data'];
$cart = $displayData['cart'];


use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\FileLayout;
use Phoca\Component\Phocacart\Administrator\Render\RenderIcon;

$headerData = [
    's'      => $s,
    'suffix' => $t['icon_suffix'],
    'number' => $t['nl'],
    'type'   => $t['checkout_icon_status'],
    'status' => 'finished',
];
$layoutStep = new FileLayout('phocacart.checkout.step', null, ['component' => 'com_phocacart']);

echo '<div class="ph-checkout-box-login ph-checkout-box-status-finished">';
echo $layoutStep->render($headerData + [
    'headerClass' => 'ph-checkout-box-header',
    'id'          => '',
    'title'       => $t['nl'] . '. ' . Text::_('COM_PHOCACART_GUEST_CHECKOUT'),
]);
echo '<div class="' . $s['c']['row'] . ' ph-checkout-box-action">';
echo '<div class="' . $s['c']['col.xs12.sm12.md12'] . '">';
echo '<form action="' . $t['linkcheckout'] . '" method="post" class="' . $s['c']['form-horizontal.form-validate'] . ' ph-checkout-add-guest" role="form" id="phCheckoutAddGuest">';
echo '<div>' . Text::_('COM_PHOCACART_GUEST_CHECKOUT') . '</div>';

if ($t['guest_checkout'] != 1 || $t['guest_checkout_auto_enable'] != 1) {
    echo '<div class="' . $s['c']['pull-right'] . ' ph-checkout-btn-login-box">';
    echo '<button type="submit" tabindex="0" name="Submit" class="' . $s['c']['btn.btn-primary.btn-sm'] . ' ph-btn ph-checkout-btn-login">' . RenderIcon::icon($s['i']['user'], '', ' ') . Text::_('COM_PHOCACART_CANCEL_GUEST_CHECKOUT') . '</button>';
    echo '</div>';
}

echo '<input type="hidden" name="option" value="com_phocacart" />';
echo '<input type="hidden" name="task" value="checkout.setguest" />';
echo '<input type="hidden" name="id" value="0" />';
echo '<input type="hidden" name="return" value="' . $t['actionbase64'] . '" />';
echo HTMLHelper::_('form.token');
echo '</form></div></div></div>';
