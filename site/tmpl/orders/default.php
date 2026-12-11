<?php
/* @package Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */
defined('_JEXEC') or die();
use Phoca\Component\Phocacart\Administrator\Image\Image;
use Phoca\Component\Phocacart\Administrator\Order\Order;
use Phoca\Component\Phocacart\Administrator\Order\OrderView;
use Phoca\Component\Phocacart\Administrator\Price\Price;
use Phoca\Component\Phocacart\Administrator\Render\RenderFront;
use Phoca\Component\Phocacart\Administrator\Render\RenderIcon;
use Phoca\Component\Phocacart\Administrator\Reward\Reward;
use Phoca\Component\Phocacart\Administrator\Route\Route as PhocaRoute;
use Phoca\Component\Phocacart\Administrator\Utils\Utils;
use Phoca\Component\Phocacart\Administrator\Utils\UtilsInfo;
use Phoca\Component\Phocacart\Administrator\Utils\UtilsSettings;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\FileLayout;
use Joomla\CMS\Router\Route;
use Phoca\Component\Phocacart\Administrator\Dispatcher\EventDispatcher;
use Phoca\Component\Phocacart\Administrator\Event\Invoice\GetElectronicInvoiceIcons;

$layoutAl 	= new FileLayout('alert', null, array('component' => 'com_phocacart'));

echo '<div id="ph-pc-orders-box" class="pc-view pc-orders-view'.$this->p->get( 'pageclass_sfx' ).'">';

echo RenderFront::renderHeader(array(Text::_('COM_PHOCACART_ORDERS')));

/*if ( $this->t['description'] != '') {
	echo '<div class="ph-desc">'. $this->t['description']. '</div>';
}*/

if ((int)$this->u->id > 0 || $this->t['token'] != '') {

	echo '<div class="'.$this->s['c']['row'].' ph-orders-header-box-row" >';

	echo '<div class="'.$this->s['c']['col.xs12.sm2.md2'].'">'.Text::_('COM_PHOCACART_ORDER_NUMBER').'</div>';
	echo '<div class="'.$this->s['c']['col.xs12.sm2.md2'].'">'.Text::_('COM_PHOCACART_STATUS').'</div>';
	echo '<div class="'.$this->s['c']['col.xs12.sm3.md3'].'">'.Text::_('COM_PHOCACART_DATE_ADDED').'</div>';
	echo '<div class="'.$this->s['c']['col.xs12.sm2.md2'].' ph-right">'.Text::_('COM_PHOCACART_TOTAL').'</div>';
	echo '<div class="'.$this->s['c']['col.xs12.sm3.md3'].' ph-center">'.Text::_('COM_PHOCACART_ACTION').'</div>';

	echo '<div class="ph-cb"></div>';
	echo '</div>';
	if (!empty($this->t['orders'])) {

		$price			= new Price();
		foreach($this->t['orders'] as $k => $v) {
			echo '<div class="'.$this->s['c']['row'].'  ph-orders-item-box-row" >';

			echo '<div class="'.$this->s['c']['col.xs12.sm2.md2'].'">'.Order::getOrderNumber($v->id, $v->date, $v->order_number).'</div>';

            $status = UtilsSettings::getOrderStatusBadge($v->status_title, $v->status_params);
			echo '<div class="'.$this->s['c']['col.xs12.sm2.md2'].'">'.$status.'</div>';

			echo '<div class="'.$this->s['c']['col.xs12.sm3.md3'].'">'.Utils::date($v->date).'</div>';

			$price->setCurrency($v->currency_id);
			$total = $price->getPriceFormat($v->total_amount);
			echo '<div class="'.$this->s['c']['col.xs12.sm2.md2'].' ph-right">'.$total.'</div>';

			echo '<div class="'.$this->s['c']['col.xs12.sm3.md3'].' ph-center">';

			$token = '';
			if ($this->t['token'] != '') {
				$token = '&o='.$this->t['token'];
			}
			if ($this->p->get('display_user_orders_details_style', 'popup') === 'popup') {
				$linkOrderView = Route::_('index.php?option=com_phocacart&view=order&tmpl=component&id=' . (int) $v->id . '&type=1' . $token);
			} else {
				$linkOrderView = Route::_('index.php?option=com_phocacart&view=order&id=' . (int) $v->id . '&type=1' . $token);
			}
			$linkInvoiceView 	= Route::_( 'index.php?option=com_phocacart&view=order&tmpl=component&id='.(int)$v->id.'&type=2'.$token );
			$linkDelNoteView 	= Route::_( 'index.php?option=com_phocacart&view=order&tmpl=component&id='.(int)$v->id.'&type=3'.$token );


			$displayDocument = json_decode($v->ordersviewdisplay, true);
			if (!is_array($displayDocument)) {$displayDocument = [];}

			$view = '';


			$linkOrderViewAttributes = 'data-popup-name="orderview" data-popup-rw="2" data-popup-rh="1.3"';

			if (in_array(1, $displayDocument)) {
				switch ($this->p->get('display_user_orders_details_style', 'popup')) {
					case 'nopopup':
						$view .= '<a href="' . $linkOrderView . '" class="' . $this->s['c']['btn.btn-success.btn-sm'] . ' ph-btn ph-orders-btn" role="button" title="' . Text::_('COM_PHOCACART_VIEW_ORDER') . '">' . RenderIcon::icon($this->s['i']['order']. ' ph-icon-order', 'title="' . Text::_('COM_PHOCACART_VIEW_ORDER') . '"') . '</a>';
						break;
					case 'blank':
						$view .= '<a href="' . $linkOrderView . '" class="' . $this->s['c']['btn.btn-success.btn-sm'] . ' ph-btn ph-orders-btn" role="button" target="_blank" title="' . Text::_('COM_PHOCACART_VIEW_ORDER') . '">' . RenderIcon::icon($this->s['i']['order']. ' ph-icon-order', 'title="' . Text::_('COM_PHOCACART_VIEW_ORDER') . '"') . '</a>';
						break;
					default:
						$view .= '<a href="' . $linkOrderView . '" class="' . $this->s['c']['btn.btn-success.btn-sm'] . ' ph-btn ph-orders-btn ph-js-window-popup" role="button" ' . $linkOrderViewAttributes . ' title="' . Text::_('COM_PHOCACART_VIEW_ORDER') . '">' . RenderIcon::icon($this->s['i']['order']. ' ph-icon-order', 'title="' . Text::_('COM_PHOCACART_VIEW_ORDER') . '"') . '</a>';
						break;
				}
			}

			if (in_array(2, $displayDocument) && $v->invoice_number != '') {
				$view .= ' <a href="' . $linkInvoiceView . '" class="' . $this->s['c']['btn.btn-danger.btn-sm'] . ' ph-btn ph-orders-btn ph-js-window-popup" role="button" ' . $linkOrderViewAttributes . '>' . RenderIcon::icon($this->s['i']['invoice']. ' ph-icon-invoice', 'title="' . Text::_('COM_PHOCACART_VIEW_INVOICE') . '"') . '</a>';
			}

			if (in_array(3, $displayDocument)) {
				$view .= ' <a href="' . $linkDelNoteView . '" class="' . $this->s['c']['btn.btn-warning.btn-sm'] . ' ph-btn ph-orders-btn ph-js-window-popup" role="button" ' . $linkOrderViewAttributes . '>' . RenderIcon::icon($this->s['i']['del-note']. ' ph-icon-del-note', 'title="' . Text::_('COM_PHOCACART_VIEW_DELIVERY_NOTE') . '"') . '</a>';
			}
			if ($this->t['plugin-pdf'] == 1 && $this->t['component-pdf']) {

				$formatPDF = '&format=pdf';
				$view .= '<br />';

				if (in_array(1, $displayDocument)) {
					$view .= '<a href="' . $linkOrderView . $formatPDF . '" class="' . $this->s['c']['btn.btn-success.btn-sm'] . ' ph-btn ph-orders-btn ph-js-window-popup" role="button" ' . $linkOrderViewAttributes . ' title="' . Text::_('COM_PHOCACART_VIEW_ORDER') . '">' . RenderIcon::icon($this->s['i']['order']. ' ph-icon-order', 'title="' . Text::_('COM_PHOCACART_VIEW_ORDER') . '"') . '<br /><span class="ph-icon-pdf-text">' . Text::_('COM_PHOCACART_PDF') . '</span></a>';
				}

				if (in_array(2, $displayDocument) && $v->invoice_number != '') {
					$view .= ' <a href="' . $linkInvoiceView . $formatPDF . '" class="' . $this->s['c']['btn.btn-danger.btn-sm'] . ' ph-btn ph-orders-btn ph-js-window-popup" role="button" ' . $linkOrderViewAttributes . ' title="' . Text::_('COM_PHOCACART_VIEW_INVOICE') . '">' . RenderIcon::icon($this->s['i']['invoice']. ' ph-icon-invoice', 'title="' . Text::_('COM_PHOCACART_VIEW_INVOICE') . '"') . '<br /><span class="ph-icon-pdf-text">' . Text::_('COM_PHOCACART_PDF') . '</span></a>';
				}

				if (in_array(3, $displayDocument)) {
					$view .= ' <a href="' . $linkDelNoteView . $formatPDF . '" class="' . $this->s['c']['btn.btn-warning.btn-sm'] . ' ph-btn ph-orders-btn ph-js-window-popup" role="button" ' . $linkOrderViewAttributes . ' title="' . Text::_('COM_PHOCACART_VIEW_DELIVERY_NOTE') . '">' . RenderIcon::icon($this->s['i']['del-note']. ' ph-icon-del-note', 'title="' . Text::_('COM_PHOCACART_VIEW_DELIVERY_NOTE') . '"') . '<br /><span class="ph-icon-pdf-text">' . Text::_('COM_PHOCACART_PDF') . '</span></a>';
				}

				//$view .= '<div class="ph-icon-pdf-text-box"><span class="ph-icon-pdf-text">'.Text::_('COM_PHOCACART_PDF').'</span><span class="ph-icon-pdf-text">'.Text::_('COM_PHOCACART_PDF').'</span><span class="ph-icon-pdf-text">'.Text::_('COM_PHOCACART_PDF').'</span></div>';

			/*	$view .= '<a href="'.$linkOrderView.$formatPDF.'" class="btn btn-transparent btn-small btn-xs ph-btn" role="button" '.$linkOrderViewHandler.'><span title="'.Text::_('COM_PHOCACART_VIEW_ORDER').'" class="'.$this->s['i']['order'].' icon-search ph-icon-success"></span><br /><span class="ph-icon-success-txt">PDF</span></a>';
				$view .= ' <a href="'.$linkInvoiceView.$formatPDF.'" class="btn btn-transparent btn-small btn-xs ph-btn" role="button" '.$linkOrderViewHandler.'><span title="'.Text::_('COM_PHOCACART_VIEW_INVOICE').'" class="'.$this->s['i']['invoice'].' icon-ph-invoice ph-icon-danger"></span><br /><span class="ph-icon-danger-txt">PDF</span></a>';
				$view .= ' <a href="'.$linkDelNoteView.$formatPDF.'" class="btn btn-transparent btn-small btn-xs ph-btn" role="button" '.$linkOrderViewHandler.'><span title="'.Text::_('COM_PHOCACART_VIEW_DELIVERY_NOTE').'" class="'.$this->s['i']['del-note'].' icon-ph-del-note ph-icon-warning"></span><br /><span class="ph-icon-warning-txt">PDF</span></a>';*/

			}

			if ($v->invoice_number != '') {
				$eInvoiceResults = EventDispatcher::dispatch(new GetElectronicInvoiceIcons((int)$v->id, ['order' => $v]));
				if (!empty($eInvoiceResults)) {
					$view .= '<br />';
					foreach ($eInvoiceResults as $eInvoiceResult) {
						if (is_array($eInvoiceResult) && !empty($eInvoiceResult['icon'])) {
							$view .= ' ' . $eInvoiceResult['icon'];
						}
					}
				}
			}

			// --- EU Right of Withdrawal button ---
			$cancelEnable = (int) $this->p->get('cancellation_enable', 0);
			if ($cancelEnable) {
				$cancelDeadlineDays   = max(14, (int) $this->p->get('cancellation_deadline_days', 14));
				$cancelDeadlineStatus = (int) $this->p->get('cancellation_deadline_status', 0);
				$cancelStartStatus    = $this->p->get('cancellation_start_status', []);
				$cancelResultStatus   = (int) $this->p->get('cancellation_result_status', 0);
				$cancelExcludeVat    = (int) $this->p->get('cancellation_exclude_vat', 1);

				$cancelEligible = true;

				// Already withdrawn?
				if ($cancelResultStatus > 0 && (int) $v->status_id === $cancelResultStatus) {
					$cancelEligible = false;
				}

				// Status filter
				if ($cancelEligible && !empty($cancelStartStatus)) {
					if (is_string($cancelStartStatus)) {
						$allowedIds = array_filter(array_map('intval', explode(',', $cancelStartStatus)));
					} else {
						$allowedIds = array_filter(array_map('intval', (array) $cancelStartStatus));
					}
					if (!empty($allowedIds) && !in_array(-1, $allowedIds, true) && !in_array((int) $v->status_id, $allowedIds, true)) {
						$cancelEligible = false;
					}
				}

				// VAT / B2B exclusion
				if ($cancelEligible && $cancelExcludeVat) {
                    $hasVat = false;
                    $orderUsers = Order::getOrderUser($v->id);
                    if (!empty($orderUsers)) {
                        foreach ($orderUsers as $ou) {
                            if (!empty($ou['vat_1']) || !empty($ou['vat_2'])) {
                                $hasVat = true;
                                break;
                            }
                        }
                    }
                    if ($hasVat) {
                        $cancelEligible = false;
                    }
                }

                // Digital products exclusion
                if ($cancelEligible && isset($v->digital_waiver) && (int)$v->digital_waiver == 1) {
                    $cancelEligible = false;
                }

				// Deadline check
				if ($cancelEligible) {
					$orderTimestamp = strtotime($v->date);

					// Override start date if a specific status is set in configuration
					if ($cancelDeadlineStatus > 0) {
						$statusDate = Order::getOrderStatusHistoryDate($v->id, $cancelDeadlineStatus);
						if ($statusDate) {
							$orderTimestamp = strtotime($statusDate);
						}
					}

					$deadline       = $orderTimestamp + ($cancelDeadlineDays * 86400);
					if (time() > $deadline) {
						$cancelEligible = false;
					}
				}

				if ($cancelEligible) {
                    $view .= '<div class="pc-cancellation-action-box">';
					$cancelUrl  = PhocaRoute::getCancellationRoute((int) $v->id, $this->t['token']);
					$view .= ' <a href="' . htmlspecialchars($cancelUrl, ENT_QUOTES, 'UTF-8') . '" class="' . $this->s['c']['btn.btn-secondary.btn-sm'] . ' ph-btn ph-orders-btn ph-cancellation-btn" role="button" title="' . Text::_('COM_PHOCACART_CANCELLATION_WITHDRAW_ORDER') . '">' . RenderIcon::icon($this->s['i']['remove'] . ' ph-icon-cancel', 'title="' . Text::_('COM_PHOCACART_CANCELLATION_WITHDRAW_ORDER') . '"') . Text::_('COM_PHOCACART_CANCELLATION_WITHDRAW_ORDER') .'</a>';

					$daysRemaining = (int) ceil(($deadline - time()) / 86400);
					if ($daysRemaining > 0) {
						$view .= ' <span class="' . $this->s['c']['label.label-warning'] . ' pc-cancellation-badge" title="' . Text::_('COM_PHOCACART_CANCELLATION_RIGHT_OF_WITHDRAWAL') . '">' . sprintf(Text::_('COM_PHOCACART_CANCELLATION_DEADLINE_DAYS_REMAINING'), $daysRemaining) . '</span>';
					}
                    $view .= '</div>';
				}
			}
			// --- end EU Right of Withdrawal button ---

			echo $view;

			echo '</div>';

			if ($this->t['display_reward_points_user_orders'] == 1) {
				echo '<div class="'.$this->s['c']['col.xs12.sm12.md12'].'">';
				$points = Reward::getRewardPointsByOrderId($v->id);
				if (!empty($points)) {
					foreach ($points as $k2 => $v2) {
						$approvedClass = 'approved';
						if ($v2->published == 0) {
							$approvedClass = 'not-approved';
						}

						if ($v2->type == 1) {

							if ($v2->published == 0) {
								echo '<div>' . Text::_('COM_PHOCACART_USER_POINTS_TO_RECEIVE') . ' <span class="'.$this->s['c']['label.label-success'].' ' . $approvedClass . '">' . $v2->points . '</span> <small>(' . Text::_('COM_PHOCACART_USER_NOT_APPROVED_YET') . ')</small></div>';
							} else {
								echo '<div>' . Text::_('COM_PHOCACART_USER_POINTS_RECEIVED') . ' <span class="'.$this->s['c']['label.label-success'].' ' . $approvedClass . '">' . $v2->points . '</span></div>';
							}
						} else if ($v2->type == -1) {
							echo '<div>' . Text::_('COM_PHOCACART_USER_POINTS_USED') . ' <span class="'.$this->s['c']['label.label-danger'].' ' . $approvedClass . '">' . $v2->points . '</span></div>';
						} else {
							//echo '<div><span class="label">'.$v->points.'</span></div>';
						}
					}

				}
				echo '</div>';
			}


			echo '<div class="'.$this->s['c']['col.xs12.sm12.md12'].'">';

			$r 							= [];
			$r['trackinglink'] 			= OrderView::getTrackingLink($v);
			$r['trackingdescription'] 	= OrderView::getTrackingDescription($v);
			$r['shippingtitle'] 		= OrderView::getShippingTitle($v);
			$r['dateshipped'] 			= OrderView::getDateShipped($v);


			if($r['shippingtitle'] != '' || $r['trackinglink'] != '') {

				echo '<div class="ph-shipping-info-box">';
				echo '<div class="ph-shipping-info-header">'.Text::_('COM_PHOCACART_SHIPPING_INFORMATION').'</div>';
				if ($r['shippingtitle'] != '') {
					echo '<div class="ph-shipping-title">'.$r['shippingtitle'].'</div>';
				}
				if ($r['trackingdescription'] != '') {
					echo '<div class="ph-tracking-desc">'.$r['trackingdescription'].'</div>';
				}
				if ($r['trackinglink'] != '') {
					echo '<div class="ph-tracking-link">'.Text::_('COM_PHOCACART_SHIPPING_TRACKING_LINK'). ': '.$r['trackinglink'].'</div>';
				}
				if ($r['dateshipped'] != '') {
					echo '<div class="ph-date-shipped">'.Text::_('COM_PHOCACART_DATE_SHIPPED'). ': '.$r['dateshipped'].'</div>';
				}
				echo '</div>';
			}
			echo '</div>';

			echo '<div class="ph-cb"></div>';
			echo '</div>';

		}
	} else {
		echo $layoutAl->render(array('type' => 'error', 'text' => Text::_('COM_PHOCACART_NO_ORDERS_ACCOUNT')));
	}

} else {
	echo $layoutAl->render(array('type' => 'error', 'text' => Text::_('COM_PHOCACART_NOT_LOGGED_IN_PLEASE_LOGIN')));
}

/*
if (!empty($this->t['categories'])) {
	echo '<div class="ph-categories">';
	$i = 0;
	$c = count($this->t['categories']);
	$nc= (int)$this->t['columns_cats'];
	$nw= 12/$nc;//1,2,3,4,6,12
	echo '<div class="row">';
	foreach ($this->t['categories'] as $v) {

		//if ($i%$nc==0) { echo '<div class="row">';}

		echo '<div class="col-sm-6 col-md-'.$nw.'">';
		echo '<div class="b-thumbnail ph-thumbnail ph-thumbnail-c">';

		$image 	= Image::getThumbnailName($this->t['path'], $v->image, 'medium');
		$link	= Route::_(PhocaRoute::getCategoryRoute($v->id, $v->alias));

		if (isset($image->rel) && $image->rel != '') {
			echo '<a href="'.$link.'">';
			echo '<img class="img-responsive ph-image" src="'.Uri::base(true).'/'.$image->rel.'" alt=""';
			if (isset($this->t['image_width_cats']) && $this->t['image_width_cats'] != '' && isset($this->t['image_height_cats']) && $this->t['image_height_cats'] != '') {
				echo ' style="width:'.$this->t['image_width_cats'].';height:'.$this->t['image_height_cats'].'"';
			}
			echo ' />';
			echo '</a>';
		}
		echo '<div class="caption">';
		echo '<h3>'.$v->title.'</h3>';

		if (!empty($v->subcategories) && (int)$this->t['display_subcat_cats_view'] > 0) {
			echo '<ul>';
			$j = 0;
			foreach($v->subcategories as $v2) {
				if ($j == (int)$this->t['display_subcat_cats_view']) {
					break;
				}
				echo '<li><a href="'.$link.'">'.$v2->title.'</a></li>';
				$j++;
			}
			echo '</ul>';
		}

		// Description box will be displayed even no description is set - to set height and have all columns same height
		echo '<div class="ph-cat-desc">';
		if ($v->description != '') {
			echo $v->description;
		}
		echo '</div>';

		echo '<p class="ph-pull-right"><a href="'.Route::_(PhocaRoute::getCategoryRoute($v->id, $v->alias)).'" class="btn btn-primary" role="button">'.Text::_('COM_PHOCACART_VIEW_CATEGORY').'</a></p>';
		echo '<div class="clearfix"></div>';
		echo '</div>';
		echo '</div>';
		echo '</div>'. "\n";

		$i++;
		// if ($i%$nc==0 || $c==$i) { echo '</div>';}
	}
	echo '</div></div>'. "\n";
}*/
echo '</div>';
echo '<div>&nbsp;</div>';
echo UtilsInfo::getInfo();
