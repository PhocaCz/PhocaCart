<?php
defined('_JEXEC') or die();
$a = $displayData['a'];
$t = $displayData['t'];
if (($a->paymentnotused ?? 0) == 1) {
    return;
}
$layout = !empty($t['opc']) ? 'edit' : ((($a->paymentview ?? 0) == 1) ? 'view' : ((($a->paymentedit ?? 0) == 1) ? 'edit' : 'pending'));
echo $this->sublayout($layout, $displayData);
