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


	$d['status']	= 'finished';

	echo '<div class="ph-checkout-box-shipping ph-checkout-box-status-'.$d['status'].'">';

	// Header
	echo $layoutStep->render($d + [
		'headerClass' => 'ph-checkout-box-header',
		'id'          => 'phcheckoutshippingview',
		'title'       => $t['ns'] . '. ' . Text::_('COM_PHOCACART_SHIPPING_OPTIONS'),
	]);


	echo '<form action="'.$t['linkcheckout'].'" method="post" class="'.$s['c']['form-horizontal.form-validate'].'" role="form" id="phCheckoutShipping">';
	echo '<div id="ph-request-message" style="display:none"></div>';

	// Body
	echo '<div class="'.$s['c']['row'].' ph-checkout-box-action">';

	echo '<div class="'.$s['c']['col.xs12.sm12.md12'].' ph-checkout-shipping-row" id="phShippingMethods" >';
	echo '<div class="ph-box-header">'.Text::_('COM_PHOCACART_SHIPPING_METHODS').'</div>';
	echo '</div>';


	/*foreach($t['shippingmethods'] as $k => $v) {

		// Display the current one selected
		if (isset($t['cartitems']['shipping']) && (int)$t['cartitems']['shipping'] == (int)$v->id) {

			//$priceI = $price->getPriceItems($v->cost, $v->taxid, $v->taxrate, $v->taxcalculationtype, $v->taxtitle, 1, 1);

			echo '<div class="col-sm-8 col-md-8 ">'.$v->title.'</div>';

			echo '<div class="col-sm-4 col-md-4">';
		/*
			if (isset($priceI['netto']) && $priceI['netto'] != '' && isset($priceI['nettotxt']) && $priceI['nettotxt'] != '') {
				//echo '<div class="col-sm-6 col-md-6"></div>';
				echo '<div class="col-sm-8 col-md-8">'.$priceI['nettotxt'].'</div>';
				echo '<div class="col-sm-4 col-md-4 ph-checkout-shipping-netto">'.$priceI['netto'].'</div>';
			}

			if (isset($priceI['tax']) && $priceI['tax'] != '' && isset($priceI['taxtxt']) && $priceI['taxtxt'] != '') {
				//echo '<div class="col-sm-6 col-md-6"></div>';
				echo '<div class="col-sm-8 col-md-8">'.$priceI['taxtxt'].'</div>';
				echo '<div class="col-sm-4 col-md-4 ph-checkout-shipping-tax">'.$priceI['tax'].'</div>';
			}

			if (isset($priceI['brutto']) && $priceI['brutto'] != '' && isset($priceI['bruttotxt']) && $priceI['bruttotxt'] != '') {
				//echo '<div class="col-sm-6 col-md-6"></div>';
				echo '<div class="col-sm-8 col-md-8">'.$priceI['bruttotxt'].'</div>';
				echo '<div class="col-sm-4 col-md-4 ph-checkout-shipping-brutto">'.$priceI['brutto'].'</div>';
			}*/
			/*echo '</div>';
			echo '<div class="ph-cb">&nbsp;</div>';
		}
	}
	echo '</div>';// end shipping cost box
	//echo '<div class="ph-cb"></div>';*/



	if (isset($t['shippingmethod']) && isset($t['shippingmethod']['title']) && $t['shippingmethod']['title'] != '') {

		//echo '<div class="'.$s['c']['row'].'">';
		echo '<div class="'.$s['c']['col.xs12.sm8.md8'].' ph-checkout-shipping-row-item">';

		if (isset($t['shippingmethod']['image']) && $t['shippingmethod']['image'] != '') {
			echo '<div class="ph-shipping-image"><img src="'.Uri::base(true) .'/'. $t['shippingmethod']['image'].'" alt="'.htmlspecialchars(strip_tags($t['shippingmethod']['title'])).'" /></div>';
		}

		echo '<div class="ph-shipping-title">'.$t['shippingmethod']['title'].'</div>';

		// Event
		$paramsShipping = [];
		if (isset($t['shippingmethod']['params_shipping']) && !empty($t['shippingmethod']['params_shipping'])) {
			$paramsShipping = json_decode($t['shippingmethod']['params_shipping'], true);
		}

		if (isset($t['shippingmethod']['method']) && $t['shippingmethod']['method'] != '') {
			$results = EventDispatcher::dispatch(new Event\Shipping\GetShippingBranchInfo('com_phocacart.checkout', $t['shippingmethod'], $paramsShipping, [
				'pluginname' => $t['shippingmethod']['method'],
			]));

			if (!empty($results)) {
				foreach ($results as $k => $v) {
					if ($v != false && isset($v['content']) && $v['content'] != '') {
						echo $v['content'];
					}
				}
			}
			/*
			// INSTRUCTIONS: test the plugin in event this way:

			protected $name 	= 'plugin_name';

			function PCSgetShippingBranchInfo($context, $shippingMethod, $eventData) {
				if (!isset($eventData['pluginname']) || isset($eventData['pluginname']) && $eventData['pluginname'] != $name) {
					return false;
				}
			}
			*/

		}


		if ($t['display_shipping_desc'] && $t['shippingmethod']['description'] != '') {
			echo '<div class="ph-checkout-shipping-desc">'.HTMLHelper::_('content.prepare', $t['shippingmethod']['description']).'</div>';
		}

		echo '</div>';

		echo '<div class="'.$s['c']['col.xs12.sm4.md4'].'">';
        if ($a->shippingdisplayeditbutton) {
            echo '<div class="'.$s['c']['pull-right'].' ph-checkout-shipping-edit">';
            echo '<button class="'.$s['c']['btn.btn-success.btn-sm'].' ph-btn">';
			//echo '<span class="' . $s['i']['edit'] . '"></span> ';
			echo RenderIcon::icon($s['i']['edit'], '', ' ');
			echo Text::_('COM_PHOCACART_EDIT_SHIPPING') . '</button>';
            echo '</div>';
        }
		echo '</div>';
        //echo '</div>'; // end checkout_shipping_row_display

	}
	//echo '<div class="ph-cb"></div>';
	echo '</div>';// end Body
	//echo '<div class="ph-cb"></div>'."\n";// end row action

	//echo '</div>'."\n";// end box action

	echo '<input type="hidden" name="shippingedit" value="1" />';
	//echo '<input type="hidden" name="tmpl" value="component" />';
	echo '<input type="hidden" name="option" value="com_phocacart" />'. "\n";
	echo '<input type="hidden" name="return" value="'.$t['actionbase64'].'" />'. "\n";
	echo HTMLHelper::_('form.token');
	echo '</form>'. "\n";
	//echo '</div>';// end checkout box row

	echo '</div>';// end box shipping

// ADD OR EDIT - user didn't add the shipping yet or user wants to edit it now
?>
