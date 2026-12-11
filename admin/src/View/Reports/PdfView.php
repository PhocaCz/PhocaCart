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
use Phoca\Component\Phocacart\Administrator\Render\RenderStyle;
use Phoca\Component\Phocacart\Administrator\Utils\Utils;
use Phoca\Component\Phocacart\Administrator\Utils\UtilsSettings;
use Joomla\CMS\MVC\View\HtmlView;
use Joomla\CMS\Factory;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Toolbar\Toolbar;
use Joomla\CMS\Router\Route;
// jimport( 'joomla.application.component.view' );
class PdfView extends HtmlView
{

	protected $state;
	protected $t;
	protected $r;
	protected $s;
	protected $params;
	protected $items 	= [];
	protected $total	= [];




	function display($tpl = null) {


		$document = Factory::getApplication()->getDocument();
		$document->setTitle(Text::_('COM_PHOCACART_REPORT'));

		$this->t				= Utils::setVars('report');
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


					$this->items	= $this->get('Items');
					$this->total	= false;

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

		$this->document->setName(Text::_('COM_PHOCACART_REPORT'));

		parent::display('report');
	}
}
?>
