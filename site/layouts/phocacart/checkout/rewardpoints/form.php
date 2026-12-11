<?php
/* @package Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */
defined('_JEXEC') or die();
$t = $displayData['t'];
$s = $displayData['s'];
$a = $displayData['a'];
$u = $displayData['u'];
$data = $displayData['data'];
$cart = $displayData['cart'];

use Phoca\Component\Phocacart\Administrator\Render\RenderIcon;
use Joomla\CMS\Language\Text;
use Joomla\CMS\HTML\HTMLHelper;

if ($t['rewards']['apply'] && !$t['cartempty']) {


	echo '<div id="ph-request-message" style="display:none"></div>';

	echo '<div class="'.$s['c']['row'].' ph-checkout-box-reward-points">';

	echo '<div class="' . $s['c']['col.xs12.sm12.md12'] . '">';

	echo '<form action="'.$t['linkcheckout'].'" method="post" class="form-inline '.$s['c']['form-horizontal.form-validate'].'" role="form" id="phCheckoutRewardPoints">';
	echo '<div class="' . $s['c']['form-group'] . '">';

	echo '<input class="'.$s['c']['form-control'].' ph-input-sm ph-input-apply-reward-points" type="text" name="phreward" id="phreward" value="'.$t['rewards']['usedvalue'].'" >';

	if ($t['rewards']['usedvalue'] != '') {
		echo '<button class="' . $s['c']['btn.btn-primary'] . ' ph-btn">';
		//echo '<span class="' . $s['i']['edit'] . '"></span> ' .
		echo RenderIcon::icon($s['i']['edit'], '', ' ');
		echo Text::_('COM_PHOCACART_CHANGE_REWARD_POINTS') . '</button>';
	} else {
		echo '<button class="' . $s['c']['btn.btn-primary'] . ' ph-btn">'.RenderIcon::icon($s['i']['save'], '', ' ') . Text::_('COM_PHOCACART_APPLY_REWARD_POINTS') . '</button>';
	}


	echo '<input type="hidden" name="task" value="checkout.saverewardpoints" />'. "\n";
	echo '<input type="hidden" name="tmpl" value="component" />';
	echo '<input type="hidden" name="option" value="com_phocacart" />'. "\n";
	echo '<input type="hidden" name="return" value="'.$t['actionbase64'].'" />'. "\n";
	echo HTMLHelper::_('form.token');
	echo '</form>'. "\n";

	echo '</div>';

	echo '<div class="' . $s['c']['col.xs12.sm12.md12'] . '">';
	echo $t['rewards']['text'];
	echo '</div>';

	echo '</div>';

	echo '</div>' . "\n";// end box action



}

?>
