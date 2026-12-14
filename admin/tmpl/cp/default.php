<?php
/* @package Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */
defined('_JEXEC') or die();
use Phoca\Component\Phocacart\Administrator\Statistics\Statistics;
use Joomla\CMS\Language\Text;
use Joomla\CMS\HTML\HTMLHelper;

$r          = $this->r;
$s			= new Statistics();
$link		= 'index.php?option='.$this->t['o'].'&view=';

$cOrdersW	= $s->getNumberOfOrders();
$cOrdersD	= $s->getNumberOfOrders(0);
$cUsersW	= $s->getNumberOfUsers();
$cUsersD	= $s->getNumberOfUsers(0);
$cAmountW	= $s->getAmountOfOrders();
$cAmountD	= $s->getAmountOfOrders(0);

//echo '<form action="index.php" method="post" name="adminForm">';

echo $r->startCp();




$topStats = [
	[
		'class'  => 'ph-cpanel-color1',
		'icon'   => 'fas fa-user',
		'period' => Text::_('COM_PHOCACART_TODAY'),
		'value'  => $cUsersD,
		'label'  => Text::plural('COM_PHOCACART_CUSTOMERS', $cUsersD),
	],
	[
		'class'  => 'ph-cpanel-color2',
		'icon'   => 'fas fa-shopping-cart',
		'period' => Text::_('COM_PHOCACART_TODAY'),
		'value'  => $cOrdersD,
		'label'  => Text::plural('COM_PHOCACART_ORDERS', $cOrdersD),
	],
	[
		'class'  => 'ph-cpanel-color3',
		'icon'   => 'fas fa-chart-bar',
		'period' => Text::_('COM_PHOCACART_TODAY'),
		'value'  => $cAmountD,
		'label'  => Text::_('COM_PHOCACART_SALES'),
	],
	[
		'class'  => 'ph-cpanel-color4',
		'icon'   => 'fas fa-user',
		'period' => Text::_('COM_PHOCACART_THIS_WEEK'),
		'value'  => $cUsersW,
		'label'  => Text::plural('COM_PHOCACART_CUSTOMERS', $cUsersW),
	],
	[
		'class'  => 'ph-cpanel-color5',
		'icon'   => 'fas fa-shopping-cart',
		'period' => Text::_('COM_PHOCACART_THIS_WEEK'),
		'value'  => $cOrdersW,
		'label'  => Text::plural('COM_PHOCACART_ORDERS', $cOrdersW),
	],
	[
		'class'  => 'ph-cpanel-color6',
		'icon'   => 'fas fa-chart-bar',
		'period' => Text::_('COM_PHOCACART_THIS_WEEK'),
		'value'  => $cAmountW,
		'label'  => Text::_('COM_PHOCACART_SALES'),
	],
];
$dataS = $s->getDataChart();
$s->renderChartJsLine('phChartAreaLine', $dataS['amount'], Text::_('COM_PHOCACART_TOTAL_AMOUNT'), $dataS['orders'], Text::_('COM_PHOCACART_TOTAL_ORDERS'), $dataS['ticks']);
$s->setFunction('phChartAreaLine', 'Line');
$s->renderFunctions();

ob_start();
?>
<div class="ph-cpanel-chart-box">
	<h3 class="ph-cpanel-color-header-block"><?php echo Text::_('COM_PHOCACART_CHART'); ?> (<?php echo Text::_('COM_PHOCACART_THIS_WEEK'); ?>)</h3>
	<div id="ph-canvas-holder2" class="phChartAreaLineholder">
		<canvas id="phChartAreaLine" class="ph-chart-area"></canvas>
	</div>
</div>
<?php
$chartBoxHtml = ob_get_clean();

ob_start();
echo '<div class="ph-extension-info-box ph-cpanel-info-box">';
echo '<div class="ph-cpanel-logo">' . HTMLHelper::_('image', $this->t['i'] . 'logo-' . str_replace('phoca', 'phoca-', $this->t['c']) . '.svg', 'Phoca.cz') . '</div>';
echo '<div class="ph-cpanel-logo-seal">' . HTMLHelper::_('image', $this->t['i'] . 'logo-phoca.png', 'Phoca.cz') . '</div>';

echo '<h3>' . Text::_($this->t['l'] . '_VERSION') . '</h3>'
	. '<p>' . $this->t['version'] . '</p>';

echo '<h3>' . Text::_($this->t['l'] . '_COPYRIGHT') . '</h3>'
	. '<p>© 2007 - ' . date('Y') . ' Jan Pavelka</p>'
	. '<p><a href="https://www.phoca.cz/" target="_blank">www.phoca.cz</a></p>';

echo '<h3>' . Text::_($this->t['l'] . '_LICENSE') . '</h3>'
	. '<p><a href="http://www.gnu.org/licenses/gpl-2.0.html" target="_blank">GPLv2</a></p>';

echo '<h3>' . Text::_($this->t['l'] . '_TRANSLATION') . ': ' . Text::_($this->t['l'] . '_TRANSLATION_LANGUAGE_TAG') . '</h3>'
	. '<p>© 2007 - ' . date('Y') . ' ' . Text::_($this->t['l'] . '_TRANSLATER') . '</p>'
	. '<p>' . Text::_($this->t['l'] . '_TRANSLATION_SUPPORT_URL') . '</p>';

echo Text::_($this->t['l'] . '_FOSS_DECLARATION');
echo Text::_($this->t['l'] . '_FOSS_DECLARATION_DESCRIPTION');

echo '<div class="ph-cp-hr"></div>'
	. '<div class="btn-group"><a class="btn btn-large btn-primary" href="https://www.phoca.cz/version/index.php?' . $this->t['c'] . '=' . $this->t['version'] . '" target="_blank"><i class="icon-loop icon-white"></i>&nbsp;&nbsp;' . Text::_($this->t['l'] . '_CHECK_FOR_UPDATE') . '</a></div>'
	. '<div class="ph-cpanel-info-logo-bottom"><a href="https://www.phoca.cz/" target="_blank">' . HTMLHelper::_('image', $this->t['i'] . 'phoca-w.svg', 'Phoca.cz') . '</a></div>';

echo '</div>';

echo '<div class="ph-extension-links-box ph-cpanel-info-box">';
echo $r->getLinks();
echo '</div>';
$infoBoxesHtml = ob_get_clean();

$isGroupedDefault = $this->cpDefaultLayout === 'grouped' && !empty($this->groupedViews);
?>
			<div class="ph-cp-overview-row" data-ph-cp-overview<?php echo !$this->cpShowStatistics ? ' hidden' : ''; ?>>
				<div class="ph-cpanel-top-stats">
					<?php foreach ($topStats as $stat) : ?>
						<div class="ph-cpanel-stat-col">
							<div class="ph-cpanel-color <?php echo $stat['class']; ?>">
								<div class="ph-cpanel-stat-top">
									<span class="ph-cpanel-color-header"><?php echo $stat['label']; ?></span>
									<span class="ph-cpanel-color-left"><span class="<?php echo $stat['icon']; ?>" aria-hidden="true"></span></span>
								</div>
								<div class="ph-cpanel-stat-value"><?php echo $stat['value']; ?></div>
								<div class="ph-cpanel-stat-period"><?php echo $stat['period']; ?></div>
							</div>
						</div>
					<?php endforeach; ?>
				</div>
				<div class="ph-cp-overview-chart">
					<?php echo $chartBoxHtml; ?>
				</div>
			</div><?php

echo '<div class="ph-box-cp">';
echo '<div class="ph-left-cp">';

echo '<div class="ph-cp-item-box" data-ph-cp-panel="flat"' . ($isGroupedDefault ? ' hidden' : '') . '>';
foreach ($this->views as $k => $v) {
	$linkV = $link . $k;
	if (isset($v[3]) && $v[3] != '') {
		$linkV = $v[3];
	}
	echo $r->quickIconButton($linkV, Text::_($v[0]), $v[1], $v[2], $k);
}
echo '</div>';

if (!empty($this->groupedViews)) {
	echo '<div class="ph-cp-groups-grid ph-cp-layout-grouped" data-ph-cp-panel="grouped"' . (!$isGroupedDefault ? ' hidden' : '') . '>';
	foreach ($this->groupedViews as $groupKey => $group) {
		$groupIcon = htmlspecialchars($group['icon'] ?? 'duotone icon-folder-open', ENT_QUOTES, 'UTF-8');
		$itemCount = count($group['items']);
		echo '<section class="ph-cp-group-card ph-cp-group-' . htmlspecialchars($groupKey, ENT_QUOTES, 'UTF-8') . '">';
		echo '<div class="ph-cp-group-header">';
		echo '<div class="ph-cp-group-header-left">';
		echo '<span class="ph-cp-group-icon"><i class="phi ' . $groupIcon . '" aria-hidden="true"></i></span>';
		echo '<h3 class="ph-cp-group-title">' . Text::_($group['title']) . '</h3>';
		echo '</div>';
		echo '<span class="ph-cp-group-count">' . $itemCount . '</span>';
		echo '</div>';
		echo '<div class="ph-cp-group-items">';
		foreach ($group['items'] as $k => $v) {
			$linkV = $link . $k;
			if (isset($v[3]) && $v[3] != '') {
				$linkV = $v[3];
			}
			echo $r->quickIconButton($linkV, Text::_($v[0]), $v[1], $v[2], $k);
		}
		echo '</div>';
		echo '</section>';
	}
	echo '</div>';
}

echo '</div>';

echo '<div class="ph-right-cp">';
echo $infoBoxesHtml;
echo '</div>';
echo '</div>';

echo $r->endCp();

echo $this->t['modalwindowdynamic'];
