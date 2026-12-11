<?php
defined('_JEXEC') or die();
$a = $displayData['a'];
$t = $displayData['t'];
$layout = 'pending';
if (!empty($t['opc']) || ($a->addressedit ?? 0) == 1) {
    $layout = 'edit';
} elseif (($a->addressview ?? 0) == 1) {
    $layout = 'view';
}
echo $this->sublayout($layout, $displayData);
