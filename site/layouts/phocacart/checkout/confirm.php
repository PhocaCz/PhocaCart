<?php
defined('_JEXEC') or die();
$a = $displayData['a'];
$t = $displayData['t'];
if (($a->confirm ?? 0) == 1 || (!empty($t['opc']) && !empty($t['opc_confirm_visible']))) {
    echo $this->sublayout('form', $displayData);
}
