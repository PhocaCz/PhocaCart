<?php
/* @package Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */
defined('_JEXEC') or die();
use Phoca\Component\Phocacart\Administrator\Booking\Booking;
use Phoca\Component\Phocacart\Administrator\Product\Product;
use Phoca\Component\Phocacart\Administrator\Render\RenderFront;
use Phoca\Component\Phocacart\Administrator\Render\RenderIcon;
use Phoca\Component\Phocacart\Administrator\Route\Route as PhocaRoute;
use Phoca\Component\Phocacart\Administrator\Subscription\Subscription;
use Phoca\Component\Phocacart\Administrator\Utils\UtilsInfo;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\FileLayout;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Helper\ModuleHelper;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Router\Route;
use Joomla\Registry\Registry;
use Joomla\CMS\Factory;
use Phoca\Component\Phocacart\Administrator\Dispatcher\EventDispatcher;
use Phoca\Component\Phocacart\Administrator\Event;

$layoutUL 		= new FileLayout('user_login', null, array('component' => 'com_phocacart'));
$layoutUR 		= new FileLayout('user_register', null, array('component' => 'com_phocacart'));

echo '<div id="ph-pc-account-box" class="pc-view pc-account-view'.$this->p->get( 'pageclass_sfx' ).'">';

echo RenderFront::renderHeader(array(Text::_('COM_PHOCACART_MY_ACCOUNT')));


/*if ( $this->t['description'] != '') {
	echo '<div class="ph-desc">'. $this->t['description']. '</div>';
}*/

if ((int)$this->u->id > 0) {

	// Reward Points
	if ((int)$this->t['display_reward_points_total_info'] > 0) {
		echo '<div class="'.$this->s['c']['row'].' ph-account-box-row" >';
		echo '<div class="'.$this->s['c']['col.xs12.sm12.md12'].' ph-account-box-header" id="phaccountrewardpoints"><h3>'.Text::_('COM_PHOCACART_REWARD_POINTS').'</h3></div>';
		echo '</div>';

		echo '<div class="'.$this->s['c']['row'].' ph-account-box-action">';

		echo '<div class="'.$this->s['c']['col.xs12.sm8.md8'].'">'. Text::_('COM_PHOCACART_TOTAL_AMOUNT_OF_YOUR_REWARD_POINTS') . ': </div>';
		echo '<div class="'.$this->s['c']['col.xs12.sm4.md4'].'">'.$this->t['rewardpointstotal'].'</div>';

		echo '<div class="ph-cb"></div>';

		echo '</div>'."\n";// end box action
	}

	// Subscriptions
	if (!empty($this->t['subscriptions'])) {
		echo '<div class="'.$this->s['c']['row'].' ph-account-box-row" >';
		echo '<div class="'.$this->s['c']['col.xs12.sm12.md12'].' ph-account-box-header" id="phaccountsubscriptions"><h3>'.Text::_('COM_PHOCACART_MY_SUBSCRIPTIONS').'</h3></div>';
		echo '</div>';

		echo '<div class="'.$this->s['c']['row'].' ph-account-box-action">';

        if (!empty($this->t['subscription_description_account_view'])) {
            echo '<div class="'.$this->s['c']['col.xs12.sm12.md12'].' ph-account-subscription-description">';
            echo $this->t['subscription_description_account_view'];
            echo '</div>';
        }

		echo '<div class="'.$this->s['c']['col.xs12.sm12.md12'].'">';
        echo '<table class="table table-striped table-hover">';
        echo '<thead>';
        echo '<tr>';
        echo '<th>'.Text::_('COM_PHOCACART_PRODUCT').'</th>';
        echo '<th>'.Text::_('COM_PHOCACART_START_DATE').'</th>';
        echo '<th>'.Text::_('COM_PHOCACART_END_DATE').'</th>';
        echo '<th>'.Text::_('COM_PHOCACART_RENEW_SUBSCRIPTION').'</th>';
		echo '<th>'.Text::_('COM_PHOCACART_STATUS').'</th>';
        echo '</tr>';
        echo '</thead>';
        echo '<tbody>';
		foreach ($this->t['subscriptions'] as $subscription) {
            $statusLabel = Subscription::getStatus($subscription->status);
            $statusStyle = Subscription::getStatusStyle($subscription->status);
             $style = '';
             if ($statusStyle != '') {
                 $style = 'class="ph-status-label ph-status-label-'.$statusStyle.'"';
             }

			$product = Product::getProduct($subscription->product_id);
            $productLink = Route::_(PhocaRoute::getItemRoute($product->id, $product->catid, $product->alias, $product->catalias));

			echo '<tr>';
            echo '<td><a href="'.$productLink.'">'.htmlspecialchars((string)$subscription->product_title).'</a></td>';
            echo '<td>'.HTMLHelper::_('date', $subscription->start_date, Text::_('DATE_FORMAT_LC4')).'</td>';
            echo '<td>'.HTMLHelper::_('date', $subscription->end_date, Text::_('DATE_FORMAT_LC4')).'</td>';
            echo '<td><a class="btn btn-success btn-small" href="'.$productLink.'" title="'.Text::_('COM_PHOCACART_RENEW_SUBSCRIPTION').'">'.Text::_('COM_PHOCACART_RENEW_SUBSCRIPTION').'</a></td>';
			echo '<td><span '.$style.'>'.Text::_($statusLabel).'</span></td>';
			echo '</tr>';
		}
        echo '</tbody>';
        echo '</table>';
		echo '</div>';

		echo '<div class="ph-cb"></div>';

		echo '</div>'."\n";// end box action
	}

	// Bookings
	if (!empty($this->t['bookings'])) {
		echo '<div class="'.$this->s['c']['row'].' ph-account-box-row">';
		echo '<div class="'.$this->s['c']['col.xs12.sm12.md12'].' ph-account-box-header" id="phaccountbookings"><h3>'.Text::_('COM_PHOCACART_MY_BOOKINGS').'</h3></div>';
		echo '</div>';

		echo '<div class="'.$this->s['c']['row'].' ph-account-box-action">';
		echo '<div class="'.$this->s['c']['col.xs12.sm12.md12'].'">';
		echo '<table class="table table-striped table-hover">';
		echo '<thead><tr>';
		echo '<th>'.Text::_('COM_PHOCACART_PRODUCT').'</th>';
		echo '<th>'.Text::_('COM_PHOCACART_BOOKING_DATE_START').'</th>';
		echo '<th>'.Text::_('COM_PHOCACART_BOOKING_DATE_END').'</th>';
		echo '<th>'.Text::_('COM_PHOCACART_BOOKING_MODE').'</th>';
		echo '<th>'.Text::_('COM_PHOCACART_STATUS').'</th>';
		echo '</tr></thead>';
		echo '<tbody>';
		foreach ($this->t['bookings'] as $booking) {
			$statusLabel = Booking::getStatus((int)$booking->status);
			$statusStyle = Booking::getStatusStyle((int)$booking->status);
			$bStyle = $statusStyle ? 'class="ph-status-label ph-status-label-'.$statusStyle.'"' : '';
			$modeLabel   = Booking::getMode((int)$booking->booking_mode);
			/*$productLink = '';
			if (!empty($booking->product_alias) && !empty($booking->catid)) {
				$productLink = Route::_(PhocaRoute::getItemRoute(
					(int)$booking->product_id, (int)$booking->catid,
					$booking->product_alias, $booking->category_alias ?? ''
				));
			}*/

			$product = Product::getProduct($booking->product_id);
            $productLink = Route::_(PhocaRoute::getItemRoute($product->id, $product->catid, $product->alias, $product->catalias));

			$productTitle = htmlspecialchars($booking->product_title ?? '');
			echo '<tr>';
			echo '<td>'.($productLink ? '<a href="'.htmlspecialchars($productLink).'">'.$productTitle.'</a>' : $productTitle).'</td>';
			echo '<td>'.HTMLHelper::_('date', $booking->booking_date_start, Text::_('DATE_FORMAT_LC4')).'</td>';
			echo '<td>'.HTMLHelper::_('date', $booking->booking_date_end,   Text::_('DATE_FORMAT_LC4')).'</td>';
			echo '<td>'.Text::_($modeLabel).'</td>';
			echo '<td><span '.$bStyle.'>'.Text::_($statusLabel).'</span></td>';
			echo '</tr>';
		}
		echo '</tbody></table>';
		echo '</div>';
		echo '</div>'."\n";// end box action
	}

	// Header
	echo '<div class="'.$this->s['c']['row'].' ph-account-box-row" >';
	echo '<div class="'.$this->s['c']['col.xs12.sm12.md12'].' ph-account-box-header" id="phaccountaddressedit"><h3>'.Text::_('COM_PHOCACART_BILLING_AND_SHIPPING_ADDRESS').'</h3></div>';
	echo '</div>';

	echo '<form action="'.$this->t['linkcheckout'].'" method="post" class="'.$this->s['c']['form-horizontal.form-validate'].'" role="form" id="phcheckoutAddress">';
	echo '<div id="ph-request-message" style="display:none"></div>';

	echo '<div class="'.$this->s['c']['row'].' ph-account-box-action">';

	if ($results = EventDispatcher::dispatch(new Event\View\Account\InsideAddressAfterHeader('com_phocacart.account', $this->data))) {
		echo '<div class="'.$this->s['c']['col.xs12.sm12.md12'].'">';
		echo trim(implode("\n", $results));
		echo '</div>';
	}


	echo '<div class="'.$this->s['c']['col.xs12.sm6.md6'].' ph-account-billing-row" id="phBillingAddress" >';
	echo '<div class="ph-box-header">'.Text::_('COM_PHOCACART_BILLING_ADDRESS').'</div>';
	echo $this->t['dataaddressform']['b'];
	echo '</div>';// end row

	echo '<div class="'.$this->s['c']['col.xs12.sm6.md6'].' ph-account-shipping-row" id="phShippingAddress" >';
	echo '<div class="ph-box-header">'.Text::_('COM_PHOCACART_SHIPPING_ADDRESS').'</div>';
	echo $this->t['dataaddressform']['s'];
	echo '</div>';// end row

	echo '<div class="ph-cb"></div>';

	echo '<div class="'.$this->s['c']['col.xs12.sm12.md12'].' '.$this->s['c']['pull-right'].' ph-right ph-account-check-box">';

	if ($this->t['dataaddressform']['s'] != '' && $this->t['delivery_billing_same_enabled'] != -1) {
		echo '<div class="'.$this->s['c']['controls'].'">';
		echo '<label><input class="'.$this->s['c']['inputbox.checkbox'].'" type="checkbox" id="phCheckoutBillingSameAsShipping" name="phcheckoutbsas" ' . $this->t['dataaddressform']['bsch'] . ' > ' . Text::_('COM_PHOCACART_DELIVERY_AND_BILLING_ADDRESSES_ARE_THE_SAME') . '</label>';
		echo '</div>';

	}

	echo '</div>';

	$pluginLayout 	= PluginHelper::importPlugin('pct');
	if ($pluginLayout) {
		$eventData	= [];
		if ($results = EventDispatcher::dispatch(new Event\Tax\UserAddressAfterAccountView('com_phocacart.account', $this->t['datauser']))) {
			foreach ($results as $k => $v) {
				if ($v != false && isset($v['content']) && $v['content'] != '') {
					echo '<div class="ph-info-view-content">'.$v['content'].'</div>';
				}
			}
		}
	}

	echo '<div class="ph-cb"></div>';

	echo '<div class="'.$this->s['c']['col.xs12.sm12.md12'].' '.$this->s['c']['pull-right'].' ph-right ph-account-address-save">';
	echo '<button class="'.$this->s['c']['btn.btn-primary.btn-sm'].' ph-btn">'.RenderIcon::icon($this->s['i']['save'], '', ' ') . Text::_('COM_PHOCACART_SAVE').'</button>';
	//echo '<input type="submit" value="submit" />';
	echo '</div>';

	echo '<div class="ph-cb"></div>';
	echo '</div>'."\n";// end box action


	echo '<input type="hidden" name="tmpl" value="component" />';
	echo '<input type="hidden" name="option" value="com_phocacart" />'. "\n";
	echo '<input type="hidden" name="task" value="checkout.saveaddress" />'. "\n";
	echo '<input type="hidden" name="typeview" value="account" />'. "\n";
	echo '<input type="hidden" name="return" value="'.$this->t['actionbase64'].'" />'. "\n";
	echo HTMLHelper::_('form.token');
	echo '</form>'. "\n";

	if ($this->t['display_edit_profile'] == 1) {


		echo $this->loadTemplate('profile');
	}

} else {

	//require_once JPATH_SITE.'/components/com_users/helpers/route.php';
	//jimport( 'joomla.application.module.helper' );
	$module = ModuleHelper::getModule('mod_login');
	$mP 	= new Registry();
	$mP->loadString($module->params);

	$lang 	= Factory::getLanguage();
	$lang->load('mod_login');

	echo '<div class="'.$this->s['c']['row'].' ph-account-box-row" >';
	//echo '<div class="ph-account-box-header" id="phaccountloginedit"><div class="ph-pull-right"><span class="'.$this->s['i']['remove-circle'].' ph-account-icon-not-ok"></span></div><h3>1. '.Text::_('COM_PHOCACART_LOGIN_REGISTER').'</h3></div>';
	echo '<div class="'.$this->s['c']['col.xs12.sm12.md12'].' ph-account-box-header" id="phaccountloginedit"><h3>'.Text::_('COM_PHOCACART_LOGIN_REGISTER').'</h3></div>';
	echo '</div>';


	echo '<div class="'.$this->s['c']['row'].' ph-account-box-action">';


	echo '<div class="'.$this->s['c']['col.xs12.sm8.md8'].' ph-right-border">';

	$d = [];
	$d['s'] = $this->s;
	$d['t'] = $this->t;
	echo $layoutUL->render($d);

	echo '</div>'. "\n";// end columns

	echo '<div class="'.$this->s['c']['col.xs12.sm4.md4'].' ph-left-border">';

	$d = [];
	$d['s'] = $this->s;
	$d['t'] = $this->t;
	echo $layoutUR->render($d);

	echo '</div>'. "\n";// end columns

	echo '<div class="ph-cb"></div>';

	echo '</div>'. "\n";// end account box login

	echo '</form>'. "\n";

}


echo '</div>';
echo '<div>&nbsp;</div>';
echo UtilsInfo::getInfo();
?>
