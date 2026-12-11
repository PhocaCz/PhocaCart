<?php
defined('_JEXEC') or die();


use Joomla\CMS\Layout\FileLayout;

$style = $displayData['s'];
$iconLayout = new FileLayout('icon_checkout_status', null, ['component' => 'com_phocacart']);
$iconData = [
    's'      => $style,
    'suffix' => $displayData['suffix'],
    'number' => $displayData['number'],
    'type'   => $displayData['type'],
    'status' => $displayData['status'],
];

echo '<div class="' . $style['c']['row'] . ' ph-checkout-box-row">';
echo '<div class="' . $style['c']['col.xs12.sm12.md12'] . ' ' . $displayData['headerClass'] . '"';
if (!empty($displayData['id'])) {
    echo ' id="' . $displayData['id'] . '"';
}
echo '>' . $iconLayout->render($iconData) . '<h3>' . $displayData['title'] . '</h3></div></div>';
