<?php
/* @package Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */
namespace Phoca\Component\Phocacart\Administrator\View\Reports;



defined( '_JEXEC' ) or die();
use Phoca\Component\Phocacart\Administrator\Date\Date as PhocaDate;
use Phoca\Component\Phocacart\Administrator\Order\OrderCalculation;
use Phoca\Component\Phocacart\Administrator\Render\RenderAdminmedia;
use Phoca\Component\Phocacart\Administrator\Render\RenderAdminviews;
use Phoca\Component\Phocacart\Administrator\Render\RenderStyle;
use Phoca\Component\Phocacart\Administrator\Utils\Utils;
use Phoca\Component\Phocacart\Administrator\Utils\UtilsExtension;
use Phoca\Component\Phocacart\Administrator\Utils\UtilsSettings;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Factory;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Toolbar\Toolbar;
use Joomla\CMS\Router\Route;
// jimport( 'joomla.application.component.view' );
class HtmlView extends BaseHtmlView
{
	protected $state;
	protected $t;
	protected $r;
	protected $s;
	protected $params;
	protected $items 	= [];
	protected $total	= [];

	function display($tpl = null) {

		$this->t				= Utils::setVars('report');
		$this->r				= new RenderAdminviews();
		$this->s                = RenderStyle::getStyles();
		$this->state			= $this->get('State');
		$this->t['date_from'] 	= $this->state->get('filter.date_from', PhocaDate::getCurrentDate(30));
		$this->t['date_to'] 	= $this->state->get('filter.date_to', PhocaDate::getCurrentDate());
		$this->t['date_days'] 	= PhocaDate::getDateDays($this->t['date_from'], $this->t['date_to']);
		$this->t['report_type'] = $this->state->get('filter.report_type', 0);
		$this->t['order_status'] = $this->state->get('filter.order_status', 0);
		$this->t['flow_type'] = $this->state->get('filter.flow_type', 1);
		$this->t['payment_type'] = $this->state->get('filter.payment_type', 0);

		$this->params			= Utils::getComponentParameters();
		$app				= Factory::getApplication();
		$this->t['format']	= $app->getInput()->get('format', '', 'string');

		if (!empty($this->t['date_days'])) {
			$count	= iterator_count($this->t['date_days']);
		} else {
			$count = 0;
		}

		$this->t['data_error'] 			= 0;
		$this->t['data_possible_days'] 	= UtilsSettings::getReportLimitDays();
		if ($count > (int)$this->t['data_possible_days']) {
			$this->state->set('filter.date_to', '');
			$this->state->set('filter.date_from', '');
			$this->t['data_error'] = 1;
			$this->t['data_error_message'] = Text::_('COM_PHOCACART_SELECT_INTERVAL_THAT_HAS_FEWER_DAYS_THAN_LIMIT'). ' '. Text::_('COM_PHOCACART_LIMIT_IS'). ': '.$this->t['data_possible_days'];
		}

		// We can report cash flow (flow type = 2) only for paid orders (
		if ($this->t['flow_type'] == 2 && $this->t['payment_type'] != 1) {
			$this->t['data_error'] = 1;
			$this->t['data_error_message'] = Text::_('COM_PHOCACART_CASH_FLOW_CAN_ONLY_BE_DISPLAYED_FOR_PAID_ORDERS');
		}

		if ($this->t['data_error'] == 0) {

			switch ($this->t['report_type']) {

				case 2:
				case 3:
				case 4:
					$this->items		= $this->get('Items');
					$this->total		= false;
					$this->currencies 	= false;
				break;

				case 0:
				case 1:
				default:
					$items				= $this->get('Items');
					$orderCalc 			= new OrderCalculation();
					$orderCalc->calculateOrderItems($items);
					$this->items		= $orderCalc->getItems();
					$this->total		= $orderCalc->getTotal();
					$this->currencies 	= $orderCalc->getCurrencies();
				break;

			}
		}

		if (count($errors = $this->get('Errors'))) {
			throw new \Exception(implode("\n", $errors), 500);
			return false;
		}

		$media = new RenderAdminmedia();

		$this->addToolbar();
		parent::display($tpl);
	}

	function addToolbar() {

		// require_once JPATH_COMPONENT.'/helpers/'.$this->t['tasks'].'.php';
		$state	= $this->get('State');
		$class = ucfirst($this->t['tasks']).'Helper';
		$canDo	= ('\Phoca\Component\Phocacart\Administrator\Helper\\' . $class)::getActions($this->t, $state->get('filter.report_id'));

		ToolbarHelper::title( Text::_( $this->t['l'].'_REPORTS' ), 'chart' );

		// This button is unnecessary but it is displayed because Joomla! design bug
		$bar = Toolbar::getInstance( 'toolbar' );
		$dhtml = '<a href="index.php?option=com_phocacart" class="btn btn-primary btn-small"><i class="icon-home-2" title="'.Text::_('COM_PHOCACART_CONTROL_PANEL').'"></i> '.Text::_('COM_PHOCACART_CONTROL_PANEL').'</a>';
		$bar->appendButton('Custom', $dhtml);

		$linkTxt 		= Route::_( 'index.php?option=com_phocacart&view=reports&tmpl=component&format=raw' );
		// Direct download
		$dhtml = '<joomla-toolbar-button><a href="'.$linkTxt.'" class="btn btn-primary btn-small ph-js-window-popup" data-window-name="orderview" data-window-features="width=880,height=560,scrollbars=yes,menubar=no,resizable=yes"><i id="ph-icon-text" class="icon-dummy fa fa-list-alt fa-fw ph-icon-text fas fa fa-file"></i>'.Text::_('COM_PHOCACART_VIEW_REPORT_HTML').'</a></joomla-toolbar-button>';
		$bar->appendButton('Custom', $dhtml);

		$this->t['plugin-pdf']		= UtilsExtension::getExtensionInfo('phocacart', 'plugin', 'phocapdf');
		$this->t['component-pdf']	= UtilsExtension::getExtensionInfo('com_phocapdf');
		if ($this->t['plugin-pdf'] == 1 && $this->t['component-pdf']) {
			$linkPdf 		= Route::_( 'index.php?option=com_phocacart&view=reports&tmpl=component&format=pdf' );
			$dhtml = '<joomla-toolbar-button><a href="'.$linkPdf.'" class="btn btn-small btn-danger ph-js-window-popup" data-window-name="orderview" data-window-features="width=880,height=560,scrollbars=yes,menubar=no,resizable=yes"><i id="ph-icon-pdf" class="icon-dummy fa fa-list-alt fa-fw ph-icon-pdf fas fa fa-file-pdf"></i>'.Text::_('COM_PHOCACART_VIEW_REPORT_PDF').'</a></joomla-toolbar-button>';
			$bar->appendButton('Custom', $dhtml);

		}
	/*
		if ($canDo->get('core.create')) {
			ToolbarHelper::addNew($this->t['task'].'.add','JTOOLBAR_NEW');
		}

		if ($canDo->get('core.edit')) {
			ToolbarHelper::editList($this->t['task'].'.edit','JTOOLBAR_EDIT');
		}
		if ($canDo->get('core.edit.state')) {

			ToolbarHelper::divider();
			ToolbarHelper::custom($this->t['tasks'].'.publish', 'publish.png', 'publish_f2.png','JTOOLBAR_PUBLISH', true);
			ToolbarHelper::custom($this->t['tasks'].'.unpublish', 'unpublish.png', 'unpublish_f2.png', 'JTOOLBAR_UNPUBLISH', true);
		}

		if ($canDo->get('core.delete')) {
			ToolbarHelper::deleteList( $this->t['l'].'_WARNING_DELETE_ITEMS', 'phocacartlogs.delete', $this->t['l'].'_DELETE');
		}*/
		ToolbarHelper::divider();
		ToolbarHelper::help( 'screen.'.$this->t['c'], true );
	}

	protected function getSortFields() {
		return array(
			/*'a.ordering'		=> Text::_('JGRID_HEADING_ORDERING'),
			'a.title' 			=> Text::_($this->t['l'] . '_TITLE'),
			'a.published' 		=> Text::_($this->t['l'] . '_PUBLISHED'),
			'a.id' 				=> Text::_('JGRID_HEADING_ID'),*/
			'a.date' 			=> Text::_($this->t['l'] . '_DATE'),
			'a.order_number' 	=> Text::_($this->t['l'] . '_ORDER_NUMBER'),
			'a.currency_code'	=> Text::_($this->t['l'] . '_CURRENCY'),

			// Only for products, eliminate in stanard report, see: administrator/components/com_phocacart/src/Field/phocacartreports.php line cca 301
			'op.title'	=> Text::_($this->t['l'] . '_PRODUCT_TITLE'),
			//'a.type'			=> Text::_($this->t['l'] . '_TYPE')
		);
	}
}
?>
