<?php
/* @package Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */

use Joomla\CMS\Factory;

defined('_JEXEC') or die();
$t = $displayData['t'];
$s = $displayData['s'];
$a = $displayData['a'];
$u = $displayData['u'];
$data = $displayData['data'];
$cart = $displayData['cart'];

use Phoca\Component\Phocacart\Administrator\Price\Price;
use Phoca\Component\Phocacart\Administrator\Render\RenderFront;
use Phoca\Component\Phocacart\Administrator\Render\RenderIcon;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\FileLayout;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\HTML\HTMLHelper;
use Phoca\Component\Phocacart\Administrator\Dispatcher\EventDispatcher;
use Phoca\Component\Phocacart\Administrator\Event;

$layoutStep = new FileLayout('phocacart.checkout.step', null, ['component' => 'com_phocacart']);
$d				= [];
$d['s']			= $s;
$d['suffix']	= $t['icon_suffix'];
$d['number']	= $t['ns'];
$d['type']		= $t['checkout_icon_status'];

$price	= new Price();




	$d['status']	= 'pending';

	echo '<div class="ph-checkout-box-shipping ph-checkout-box-status-'.$d['status'].'">';

	echo $layoutStep->render($d + [
		'headerClass' => 'ph-checkout-box-header-pas',
		'id'          => '',
		'title'       => $t['ns'] . '. ' . Text::_('COM_PHOCACART_SHIPPING_OPTIONS'),
	]);

	echo '</div>';// end box shipping
?>
