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
namespace Phoca\Component\Phocacart\Administrator\Render;



defined('_JEXEC') or die();
use Phoca\Component\Phocacart\Administrator\Booking\Booking;
use Phoca\Component\Phocacart\Administrator\Utils\Utils;
use Joomla\CMS\Factory;
use Joomla\CMS\Version;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Session\Session;


class RenderAdminmedia
{

	protected $document		= false;
	public $compatible		= false;
	public $view 			= '';
	public $option			= 'com_phocacart';

	public function __construct() {


		$app				= Factory::getApplication();
		$version 			= new Version();
		$this->compatible 	= $version->isCompatible('4.0.0-alpha');
		$this->document		= Factory::getApplication()->getDocument();
		$this->view			= $app->getInput()->get('view');
		$this->option 		= 'com_phocacart';
		$paramsC 			= Utils::getComponentParameters();
		$wa 				= $app->getDocument()->getWebAssetManager();


		Text::script('COM_PHOCACART_MENU_BACK');
		Text::script('COM_PHOCACART_MENU_PHOCACART');
		Text::script('COM_PHOCACART_AJAX_ERROR');
		Text::script('COM_PHOCACART_CREATED');
		Text::script('COM_PHOCACART_ADDED');
		Text::script('COM_PHOCACART_EDITED');
		Text::script('COM_PHOCACART_NOT_CREATED_YET');
		Text::script('COM_PHOCACART_NOT_ADDED_YET');
		Text::script('COM_PHOCACART_NOT_EDITED_YET');
		Text::script('JGLOBAL_VALIDATION_FORM_FAILED');
		Text::script('COM_PHOCACART_ERROR_CATEGORY_NOT_SELECTED');
		$wa->registerAndUseScript('com_phocacart.phocacartadmin', 'media/com_phocacart/js/administrator/phocacartadmin.js', ['version' => 'auto']);
		if (strtolower((string)$this->view) === 'phocacartbookings' || strtolower((string)$this->view) === 'bookings') {
			$this->loadBooking();
		}

		// FORM
		// Lang starting with "PHOCA_" - general phoca string used e.g. in general JS libraries
		$this->document->addScriptOptions('phLang', array(
			'COM_PHOCACART_CLOSE' => Text::_('COM_PHOCACART_CLOSE'),
			'COM_PHOCACART_ERROR_TITLE_NOT_SET' => Text::_('COM_PHOCACART_ERROR_TITLE_NOT_SET'),
			'PHOCA_CLICK_TO_EDIT' => Text::_('COM_PHOCACART_CLICK_TO_EDIT'),
			'PHOCA_CANCEL' => Text::_('COM_PHOCACART_CANCEL'),
			'PHOCA_SUBMIT' => Text::_('COM_PHOCACART_SUBMIT'),
			'PHOCA_PLEASE_RELOAD_PAGE_TO_SEE_UPDATED_INFORMATION' => Text::_('COM_PHOCACART_PLEASE_RELOAD_PAGE_TO_SEE_UPDATED_INFORMATION')
		));
		$this->document->addScriptOptions('phVars', array('token' => Session::getFormToken(), 'urleditinplace' => Uri::base(true).'/index.php?option=com_phocacart&task=editinplace.editinplacetext&format=json&'. Session::getFormToken().'=1'));

		$phParams = [];
		$phParams['barcode_scanning_product_list'] = $paramsC->get('barcode_scanning_product_list', 0);

		$this->document->addScriptOptions('phParams', $phParams);
		$wa->registerAndUseScript(
			'com_phocacart.phocacartformadmin',
			'media/com_phocacart/js/administrator/phocacartformadmin.js',
			['version' => 'auto'],
			[],
			['com_phocacart.phocacartadmin']
		);

		//HTMLHelper::_('stylesheet', 'media/com_phocacart/bootstrap/css/bootstrap.glyphicons.min.css', array('version' => 'auto'));
		//HTMLHelper::_('stylesheet', 'media/com_phocacart/bootstrap/css/bootstrap-grid.min.css', array('version' => 'auto'));
		///HTMLHelper::_('stylesheet', 'media/com_phocacart/css/administrator/phocacart.css', array('version' => 'auto'));
		///HTMLHelper::_('stylesheet', 'media/com_phocacart/css/administrator/phocacarttheme.css', array('version' => 'auto'));
		$wa->registerAndUseStyle('com_phocacart.phocacart', 'media/com_phocacart/css/administrator/phocacart.css', ['version' => 'auto']);
		$a =$wa->registerAndUseStyle('com_phocacart.phocacarttheme', 'media/com_phocacart/css/administrator/phocacarttheme.css', ['version' => 'auto']);
		Utils::loadAdministrationPresetAssets($wa);

		//HTMLHelper::_('stylesheet', 'media/com_phocacart/css/administrator/phocacartcustom.css', array('version' => 'auto'));
		//HTMLHelper::_('stylesheet', 'media/com_phocacart/bootstrap/css/bootstrap.glyphicons-icons-only.min.css', array('version' => 'auto'));


		// CP View - load everywhere because of menu
		//if ($this->view ==  null) {
			///HTMLHelper::_('stylesheet', 'media/com_phocacart/duotone/joomla-fonts.css', array('version' => 'auto'));
			$wa->registerAndUseStyle('com_phocacart.duotone', 'media/com_phocacart/duotone/joomla-fonts.css', ['version' => 'auto']);
		//}


		//if ($this->compatible) {
			////HTMLHelper::_('stylesheet', 'media/com_phocacart/css/administrator/4.css', array('version' => 'auto'));
			$wa->registerAndUseStyle('com_phocacart.v4', 'media/com_phocacart/css/administrator/4.css', ['version' => 'auto']);
		//} else {
		//	HTMLHelper::_('stylesheet', 'media/com_phocacart/css/administrator/3.css', array('version' => 'auto'));
		//}


		//if(Utils::isJCompatible('3.7')) {
			//HTMLHelper::_('stylesheet', 'media/com_phocacart/css/administrator/37.css', array('version' => 'auto'));
		//}

		$lang = Factory::getLanguage();
		if ($lang->isRtl()){
			///HTMLHelper::_('stylesheet', 'media/com_phocacart/css/administrator/rtl.css', array('version' => 'auto'));
			$wa->registerAndUseStyle('com_phocacart.rtl', 'media/com_phocacart/css/administrator/rtl.css', ['version' => 'auto']);
		}

		$wa->registerAndUseStyle('com_phocacart.themedark', 'media/com_phocacart/css/administrator/theme-dark.css', ['version' => 'auto'], [], ['template.active']);

		// EDIT IN PLACE
		$wa->registerAndUseScript('com_phocacart.edit', 'media/com_phocacart/js/edit/phocaedit.js', ['version' => 'auto'], ['defer' => true]);
		$wa->registerAndUseStyle('com_phocacart.edit', 'media/com_phocacart/js/edit/phocaedit.css', ['version' => 'auto']);
	}

	public function loadOptions($load = 0) {
		if ($load == 1) {
			///HTMLHelper::_('stylesheet', 'media/com_phocacart/css/administrator/phocacartoptions.css', array('version' => 'auto'));
			$app				= Factory::getApplication();
			$wa 				= $app->getDocument()->getWebAssetManager();
			$wa->registerAndUseStyle('com_phocacart.phocacartoptions', 'media/com_phocacart/css/administrator/phocacartoptions.css', ['version' => 'auto']);
		}
	}

	public function loadBooking() {
		/** @var CMSWebApplicationInterface $app */
$app = Factory::getApplication();
		$wa  = $app->getDocument()->getWebAssetManager();

		$phBookingStrings = [
                'COM_PHOCACART_BOOKING_NIGHT',
                'COM_PHOCACART_BOOKING_NIGHTS',
                'COM_PHOCACART_BOOKING_OCCUPIED',
                'COM_PHOCACART_BOOKING_PREV_MONTH',
                'COM_PHOCACART_BOOKING_NEXT_MONTH',
                'COM_PHOCACART_BOOKING_TODAY',
                'COM_PHOCACART_BOOKING_DEPARTURE',
                'COM_PHOCACART_BOOKING_ARRIVAL',
                'COM_PHOCACART_BOOKING_TURNOVER',
                'COM_PHOCACART_BOOKING_TURNOVER_DAY_DESC',
                'COM_PHOCACART_BOOKING_DATES',
                'COM_PHOCACART_BOOKING_CLEAR_SELECTED_DATES',
                'COM_PHOCACART_BOOKING_SELECTED_CHECKIN_DESELECT',
                'COM_PHOCACART_BOOKING_SELECTED_CHECKOUT_DESELECT',
                'COM_PHOCACART_BOOKING_RANGE_CONTAINS_BOOKED',
                'COM_PHOCACART_RESET',
                'COM_PHOCACART_GUEST',
				'COM_PHOCACART_ORDER_NR'
            ];

            $phCoreStrings = [
                'JANUARY', 'FEBRUARY', 'MARCH', 'APRIL', 'MAY', 'JUNE',
                'JULY', 'AUGUST', 'SEPTEMBER', 'OCTOBER', 'NOVEMBER', 'DECEMBER',
                'MONDAY', 'TUESDAY', 'WEDNESDAY', 'THURSDAY', 'FRIDAY', 'SATURDAY', 'SUNDAY',
                'MON', 'TUE', 'WED', 'THU', 'FRI', 'SAT', 'SUN',
            ];

            $wa->useScript('core');

            foreach (array_merge($phBookingStrings, $phCoreStrings) as $string) {
                Text::script($string);
            }

		$wa->registerAndUseStyle('com_phocacart.main', 'media/com_phocacart/css/main.css', ['version' => 'auto']);
		$wa->registerAndUseScript('com_phocacart.booking', 'media/com_phocacart/js/phoca/phocacartbooking.js', ['version' => 'auto']);
	}
}
?>
