<?php
defined('_JEXEC') or die();
$a = $displayData['a'];
$t = $displayData['t'];
if (($a->shippingnotused ?? 0) == 1) {
    return;
}
$layout = !empty($t['opc']) ? 'edit' : (($a->shippingview ?? 0) ? 'view' : ((($a->shippingedit ?? 0) == 1) ? 'edit' : 'pending'));
echo $this->sublayout($layout, $displayData);
