<?php
/**
 * @package   Phoca Cart
 * @author    Jan Pavelka - https://www.phoca.cz
 * @copyright Copyright (C) Jan Pavelka https://www.phoca.cz
 * @license   http://www.gnu.org/licenses/gpl-2.0.html GNU/GPLv2 and later
 * @cms       Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license   http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 */
namespace Phoca\Component\Phocacart\Administrator\User;



defined('_JEXEC') or die();

use Phoca\Component\Phocacart\Administrator\Cart\Cart;
use Phoca\Component\Phocacart\Administrator\Category\Category as PhocaCategory;
use Phoca\Component\Phocacart\Administrator\Country\Country;
use Phoca\Component\Phocacart\Administrator\Coupon\Coupon;
use Phoca\Component\Phocacart\Administrator\Currency\Currency;
use Phoca\Component\Phocacart\Administrator\Download\Download;
use Phoca\Component\Phocacart\Administrator\Feed\Feed;
use Phoca\Component\Phocacart\Administrator\Group\Group;
use Phoca\Component\Phocacart\Administrator\Manufacturer\Manufacturer;
use Phoca\Component\Phocacart\Administrator\Order\Order;
use Phoca\Component\Phocacart\Administrator\Order\OrderView;
use Phoca\Component\Phocacart\Administrator\Parameter\Parameter;
use Phoca\Component\Phocacart\Administrator\Payment\Payment;
use Phoca\Component\Phocacart\Administrator\Region\Region;
use Phoca\Component\Phocacart\Administrator\Review\Review;
use Phoca\Component\Phocacart\Administrator\Reward\Reward;
use Phoca\Component\Phocacart\Administrator\Section\Section;
use Phoca\Component\Phocacart\Administrator\Shipping\Shipping;
use Phoca\Component\Phocacart\Administrator\Specification\Specification;
use Phoca\Component\Phocacart\Administrator\Statistics\Statistics;
use Phoca\Component\Phocacart\Administrator\Tag\Tag;
use Phoca\Component\Phocacart\Administrator\Tax\Tax;
use Phoca\Component\Phocacart\Administrator\Time\Time;
use Phoca\Component\Phocacart\Administrator\Unit\Unit;
use Phoca\Component\Phocacart\Administrator\User\User as PhocaUser;
use Phoca\Component\Phocacart\Administrator\Utils\Utils;
use Phoca\Component\Phocacart\Administrator\Vendor\Vendor;
use Phoca\Component\Phocacart\Administrator\Wishlist\Wishlist;
use Phoca\Component\Phocacart\Administrator\Zone\Zone;
use Joomla\CMS\Factory;

class AdvancedACL
{
	private static array $permissionsMap = [
		'phocacartattributea' => 'phocacart.products',
		'phocacartbulkprice' => 'phocacart.bulkprices',
		'phocacartbulkprices' => 'phocacart.bulkprices',
		'Cart' => 'phocacart.users',
		'phocacartcatalogs' => 'phocacart.categories',
		'phocacartcategories' => 'phocacart.categories',
		'PhocaCategory' => 'phocacart.categories',
        'phocacartcontenttype' => 'phocacart.contenttypes',
        'phocacartcontenttypes' => 'phocacart.contenttypes',
		'phocacartcountries' => 'phocacart.countries',
		'Country' => 'phocacart.countries',
		'Coupon' => 'phocacart.coupons',
		'phocacartcoupons' => 'phocacart.coupons',
		'phocacartcouponview' => 'phocacart.coupons',
		'phocacartcurrencies' => 'phocacart.currencies',
		'Currency' => 'phocacart.currencies',
		'phocacartdiscount' => 'phocacart.discounts',
		'phocacartdiscounts' => 'phocacart.discounts',
		'Download' => 'phocacart.downloads',
		'phocacartdownloads' => 'phocacart.downloads',
		'phocacarteditbulkprice' => 'phocacart.bulkprices',
		'phocacarteditcurrentattributesoptions' => 'phocacart.products',
		'phocacarteditproductpointgroup' => 'phocacart.products',
		'phocacarteditproductpricegroup' => 'phocacart.products',
		'phocacarteditproductpricehistory' => 'phocacart.products',
		'phocacarteditstatus' => 'phocacart.orders',
		'phocacarteditstockadvanced' => 'phocacart.products',
		'phocacartedittax' => 'phocacart.countries',
		'phocacartexports' => 'phocacart.exports',
		'phocacartextensions' => 'phocacart.extensions',
		'Feed' => 'phocacart.feeds',
		'phocacartfeeds' => 'phocacart.feeds',
		'phocacartformfield' => 'phocacart.formfields',
		'phocacartformfields' => 'phocacart.formfields',
		'Group' => 'phocacart.groups',
		'phocacartgroups' => 'phocacart.groups',
		'phocacarthits' => 'phocacart.hits',
		'phocacartimagea' => 'phocacart.products',
		'phocacartimports' => 'phocacart.imports',
		'phocacartitem' => 'phocacart.products',
		'phocacartitema' => 'phocacart.products',
		'phocacartitems' => 'phocacart.products',
		'phocacartlogs' => 'phocacart.logs',
		'Manufacturer' => 'phocacart.manufacturers',
		'phocacartmanufacturers' => 'phocacart.manufacturers',
		'Order' => 'phocacart.orders',
		'phocacartorders' => 'phocacart.orders',
		'OrderView' => 'phocacart.orders',
		'Parameter' => 'phocacart.parameters',
		'phocacartparameters' => 'phocacart.parameters',
		'phocacartparametervalue' => 'phocacart.parameters',
		'phocacartparametervalues' => 'phocacart.parameters',
		'Payment' => 'phocacart.payments',
		'phocacartpayments' => 'phocacart.payments',
		'phocacartquestion' => 'phocacart.questions',
		'phocacartquestions' => 'phocacart.questions',
		'Region' => 'phocacart.countries',
		'phocacartregions' => 'phocacart.countries',
		'phocacartreports' => 'phocacart.reports',
		'Review' => 'phocacart.reviews',
		'phocacartreviews' => 'phocacart.reviews',
		'Reward' => 'phocacart.rewards',
		'phocacartrewards' => 'phocacart.rewards',
		'Section' => 'phocacart.sections',
		'phocacartsections' => 'phocacart.sections',
		'Shipping' => 'phocacart.shippings',
		'phocacartshippings' => 'phocacart.shippings',
		'Specification' => 'phocacart.specifications',
		'phocacartspecifications' => 'phocacart.specifications',
		'Statistics' => 'phocacart.statistics',
		'phocacartstatus' => 'phocacart.statuses',
		'phocacartstatuses' => 'phocacart.statuses',
		'phocacartstockstatus' => 'phocacart.stockstatuses',
		'phocacartstockstatuses' => 'phocacart.stockstatuses',
		'phocacartsubmititem' => 'phocacart.submititems',
		'phocacartsubmititems' => 'phocacart.submititems',
		'Tag' => 'phocacart.tags',
		'phocacarttags' => 'phocacart.tags',
		'Tax' => 'phocacart.taxes',
		'phocacarttaxes' => 'phocacart.taxes',
		'Time' => 'phocacart.times',
		'phocacarttimes' => 'phocacart.times',
		'Unit' => 'phocacart.sections',
		'phocacartunits' => 'phocacart.sections',
		'phocacartunittests' => 'phocacart.',
		'PhocaUser' => 'phocacart.users',
		'phocacartusers' => 'phocacart.users',
		'Vendor' => 'phocacart.vendors',
		'phocacartvendors' => 'phocacart.vendors',
		'Wishlist' => 'phocacart.wishlists',
		'phocacartwishlists' => 'phocacart.wishlists',
		'Zone' => 'phocacart.countries',
		'phocacartzones' => 'phocacart.countries',
	];

	public static function getActionFromView(string $view): ?string
	{
		if (isset(static::$permissionsMap[$view])) {
			return static::$permissionsMap[$view];
		}

		return null;
	}

	public static function authorise(string $action): bool
	{
		$params = Utils::getComponentParameters();
		if (!$params->get('use_advanced_permissions')) {
			return true;
		}

		$user = Factory::getApplication()->getIdentity();
		return $user->authorise($action, 'com_phocacart');
	}
}
