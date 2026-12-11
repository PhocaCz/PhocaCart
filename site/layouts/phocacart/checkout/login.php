<?php
defined('_JEXEC') or die();
$t = $displayData['t'];
$s = $displayData['s'];
$a = $displayData['a'];
$u = $displayData['u'];
$data = $displayData['data'];
$cart = $displayData['cart'];


$layout = null;

switch ((int) ($a->login ?? 0)) {
    case 0:
        $layout = 'options';
        break;
    case 1:
        $layout = 'authenticated';
        break;
    case 2:
        $layout = 'guest';
        break;
}

if ($layout !== null) {
    echo $this->sublayout($layout, $displayData);
}
