<?php
defined('_JEXEC') or die();
$t = $displayData['t'];
$s = $displayData['s'];
$a = $displayData['a'];
$u = $displayData['u'];
$data = $displayData['data'];
$cart = $displayData['cart'];


use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\FileLayout;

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
    'id'          => 'phcheckoutloginview',
    'title'       => $t['nl'] . '. ' . Text::_('COM_PHOCACART_LOGIN_REGISTER'),
]);
echo '<div class="' . $s['c']['row'] . ' ph-checkout-box-action">';
echo '<div class="' . $s['c']['col.xs12.sm12.md12'] . '">';
echo '<div>' . Text::_('COM_PHOCACART_YOU_ARE_LOGGED_IN_AS') . ' <b>' . $u->name . '</b></div>';
echo '</div></div></div>';
