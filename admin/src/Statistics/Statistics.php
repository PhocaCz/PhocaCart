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
namespace Phoca\Component\Phocacart\Administrator\Statistics;



defined('_JEXEC') or die();
use Phoca\Component\Phocacart\Administrator\Date\Date as PhocaDate;
use Phoca\Component\Phocacart\Administrator\Render\RenderMedia;
use Phoca\Component\Phocacart\Administrator\Utils\Utils;
use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;


final class Statistics
{
	protected $fn = [];
	protected $charts = [];

	public function __construct() {

		$app	= Factory::getApplication();
		if ($app->isClient('administrator')) {
			HTMLHelper::_('script', 'media/com_phocacart/js/chartjs/chart.umd.min.js', ['version' => 'auto'], ['defer' => true]);
		} else {
			$media = RenderMedia::getInstance('main');
			$media->renderChartJs();
		}
		HTMLHelper::_('script', 'media/com_phocacart/js/administrator/phocacartstatistics.js', ['version' => 'auto'], ['defer' => true]);

	}

	private function normalizeChartValues($values, $numeric = false) {
		if (!is_array($values)) {
			$values = trim((string) $values);
			if ($values === '') {
				return [];
			}
			$values = str_getcsv($values, ',', "'", '\\');
		}

		$values = array_values($values);
		if ($numeric) {
			return array_map(static function ($value) {
				return is_numeric($value) ? (float) $value : null;
			}, $values);
		}

		return array_map(static function ($value) {
			return (string) $value;
		}, $values);
	}

	public function renderChartJsLine($id, $dataA, $dataALabel, $dataB, $dataBLabel, $dataX) {
		$this->charts[$id] = [
			'type' => 'line',
			'data' => [
				'labels' => $this->normalizeChartValues($dataX),
				'datasets' => [
					[
						'data' => $this->normalizeChartValues($dataA, true),
						'yAxisID' => 'y-axis-2',
						'label' => (string) $dataALabel,
						'borderColor' => 'rgba(247,99,151,1)',
						'backgroundColor' => 'rgba(247,99,151,0.5)',
						'pointBorderColor' => 'rgba(247,99,151,0.8)',
						'pointBackgroundColor' => 'rgba(255,255,255,1)',
						'pointBorderWidth' => 1,
						'pointRadius' => 4,
						'pointHoverRadius' => 5,
						'tension' => 0.4,
					],
					[
						'data' => $this->normalizeChartValues($dataB, true),
						'yAxisID' => 'y-axis-1',
						'label' => (string) $dataBLabel,
						'borderColor' => 'rgba(255,170,0,1)',
						'backgroundColor' => 'rgba(255,170,0,0.5)',
						'pointBorderColor' => 'rgba(255,170,0,0.8)',
						'pointBackgroundColor' => 'rgba(255,255,255,1)',
						'pointBorderWidth' => 1,
						'pointRadius' => 4,
						'pointHoverRadius' => 5,
						'tension' => 0.4,
					],
				],
			],
			'options' => [
				'responsive' => true,
				'interaction' => ['mode' => 'index', 'axis' => 'x', 'intersect' => false],
				'plugins' => ['legend' => ['labels' => ['color' => 'rgba(255,255,255,0.8)']]],
				'scales' => [
					'x' => [
						'display' => true,
						'grid' => ['drawOnChartArea' => true, 'offset' => false, 'color' => 'rgba(255,255,255,0.2)', 'lineWidth' => 1],
						'ticks' => ['color' => 'rgba(255,255,255,0.9)'],
					],
					'y-axis-1' => [
						'type' => 'linear',
						'display' => true,
						'position' => 'left',
						'grid' => ['drawOnChartArea' => true, 'color' => 'rgba(255,255,255,0.2)', 'lineWidth' => 1],
						'ticks' => ['color' => 'rgba(255,255,255,0.9)', 'callback' => 'integerTick'],
					],
					'y-axis-2' => [
						'type' => 'linear',
						'display' => true,
						'position' => 'right',
						'grid' => ['drawOnChartArea' => false, 'color' => 'rgba(255,255,255,0.2)'],
						'ticks' => ['color' => 'rgba(255,255,255,0.9)', 'callback' => 'integerTick'],
					],
				],
			],
		];
	}

	public function renderChartJsLine2($id, $dataA, $dataALabel, $dataX) {
		$this->charts[$id] = [
			'type' => 'line',
			'data' => [
				'labels' => $this->normalizeChartValues($dataX),
				'datasets' => [[
					'data' => $this->normalizeChartValues($dataA, true),
					'yAxisID' => 'y-axis-2',
					'label' => (string) $dataALabel,
					'borderColor' => 'rgba(52,140,212,1)',
					'backgroundColor' => 'rgba(52,140,212,0.3)',
					'pointBorderColor' => 'rgba(255,255,255,1)',
					'pointBackgroundColor' => 'rgba(52,140,212,1)',
					'pointBorderWidth' => 1,
					'pointRadius' => 4,
					'pointHoverRadius' => 5,
					'tension' => 0.4,
				]],
			],
			'options' => [
				'responsive' => true,
				'interaction' => ['mode' => 'index', 'axis' => 'x', 'intersect' => false],
				'plugins' => ['legend' => ['labels' => ['color' => '#000000']]],
				'scales' => [
					'x' => [
						'display' => true,
						'grid' => ['drawOnChartArea' => true, 'offset' => false, 'color' => '#ffffff', 'lineWidth' => 1],
						'ticks' => ['color' => '#000000'],
					],
					'y-axis-2' => [
						'type' => 'linear',
						'display' => true,
						'position' => 'right',
						'grid' => ['drawOnChartArea' => false, 'color' => '#ffffff'],
						'ticks' => ['color' => '#000000', 'callback' => 'integerTick'],
					],
				],
			],
		];
	}

	public function renderChartJsPie($id, $data, $limit = 5) {
		$palette = ['#FFCC33', '#FF6633', '#FF3366', '#FF33CC', '#CC33FF'];
		$values = [];
		$labels = [];
		$colors = [];

		foreach (array_slice((array) $data, 0, (int) $limit, true) as $item) {
			$values[] = is_numeric($item['items'] ?? null) ? (float) $item['items'] : 0;
			$labels[] = (string) ($item['title'] ?? '');
			$colors[] = $palette[count($colors) % count($palette)];
		}

		$this->charts[$id] = [
			'type' => 'pie',
			'data' => [
				'labels' => $labels,
				'datasets' => [[
					'data' => $values,
					'backgroundColor' => $colors,
				]],
			],
			'options' => ['responsive' => true],
		];
	}

	public function setFunction($id, $type) {
		$this->fn[$id]['id'] = $id;
		$this->fn[$id]['type'] = $type;
		$this->fn[$id]['area'] = $id;
	}

	public function renderFunctions() {
		$chartOptions = [];
		foreach ($this->fn as $chart) {
			if (!isset($this->charts[$chart['id']])) {
				throw new \LogicException('Chart configuration is missing for ' . $chart['id']);
			}

			$chartOptions[$chart['area']] = [
				'id' => $chart['area'],
				'type' => $chart['type'],
				'config' => $this->charts[$chart['id']],
			];
		}

		Factory::getApplication()->getDocument()->addScriptOptions('phCharts', $chartOptions);
	}

	public function getDataChart($numberOfDate = '', $dateFrom = '', $dateTo = '') {


		$db	= Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class);
		$q	= $db->getQuery(true);

		//- $q->select('a.id, DATE(a.date) AS date_only, COUNT(DATE(a.date)) AS count_orders');
		$q->select('DATE(a.date) AS date_only, COUNT(DATE(a.date)) AS count_orders');
		$q->from('`#__phocacart_orders` AS a');

		$q->select('SUM(t.amount) AS order_amount');
		$q->join('LEFT', '#__phocacart_order_total AS t ON a.id=t.order_id');
		$q->where('t.type = \'brutto\'' );

		// Filter by order status
		$whereOrderStatus = '';
		if (!Statistics::setWhereByOrderStatus($whereOrderStatus)) {
			return false;
		}
		if ($whereOrderStatus != '') {
			$q->where( $whereOrderStatus );
		}

		if ($numberOfDate == '') {
			$numberOfDate = 6; //7 days
		}
		if ($dateFrom == '') {
			$dateFrom 	= PhocaDate::getCurrentDate($numberOfDate);
		}
		if ($dateTo == '') {
			$dateTo 	= PhocaDate::getCurrentDate();
		}
		$dateDays = PhocaDate::getDateDays($dateFrom, $dateTo);



		if ($dateTo != '' && $dateFrom != '') {
			$dateFrom 	= $db->Quote($dateFrom);
			$dateTo 	= $db->Quote($dateTo);
			$q->where('DATE(a.date) >= '.$dateFrom.' AND DATE(a.date) <= '.$dateTo );
		}
		//- $q->group('DATE(a.date), a.id');
		$q->group('DATE(a.date)');

		$q->order($db->escape('a.date ASC'));
		//echo nl2br(str_replace('#__', 'jos_', $q->__toString()));
		$db->setQuery($q);

		$items = $db->loadObjectList();


		$amount		= [];
		$orders		= [];
		if (!empty($items) && !empty($dateDays)) {

			foreach($dateDays as $date) {
				$amount[ $date->format('Y-m-d') ] = 0;
				$orders[ $date->format('Y-m-d') ] = 0;
			}

			foreach($items as $k => $v) {

				if (isset($amount[$v->date_only])) {

					//- $amount[$v->date_only] += $v->order_amount;
					$amount[$v->date_only] = $v->order_amount;
				}
				if (isset($orders[$v->date_only])) {
					//- $orders[$v->date_only] += $v->count_orders;
					$orders[$v->date_only] = $v->count_orders;
				}
			}
		}


		$dataAmount = [];
		$dataOrders = [];
		$dataTicks = [];
		foreach ($amount as $k => $v) {
			$dataAmount[] = (int) $v;
		}
		foreach ($orders as $k => $v) {
			$dataOrders[] = (int) $v;
			$dataTicks[] = (string) $k;
		}

		$rData				= [];
		$rData['amount']	= $dataAmount;
		$rData['orders']	= $dataOrders;
		$rData['ticks']		= $dataTicks;

		return $rData;
	}

	public function getNumberOfOrders($numberOfDate = -1, $dateFrom = '', $dateTo = '') {

		if ($numberOfDate == -1) {
			$numberOfDate = 7;
		}

		if ($dateFrom == '') {
			$dateFrom 	= PhocaDate::getCurrentDate($numberOfDate);
		}
		if ($dateTo == '') {
			$dateTo 	= PhocaDate::getCurrentDate();
		}

		$db		= Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class);
		$q = 'SELECT COUNT(a.id) FROM #__phocacart_orders AS a WHERE a.published = 1';
		$q .= ' AND DATE(a.date) >= '.$db->quote($dateFrom).' AND DATE(a.date) <= '.$db->quote($dateTo);

		$whereOrderStatus = '';
		if (!Statistics::setWhereByOrderStatus($whereOrderStatus)) {
			return 0;
		}
		if ($whereOrderStatus != '') {
			$q .= 'AND '.$whereOrderStatus;
		}

		$db->setQuery($q);
		$count = $db->loadRow();
		if (isset($count[0]) && (int)$count[0] != 0) {
			return Statistics::abreviateNumbers($count[0]);
		}
		return 0;
	}

	public function getNumberOfUsers($numberOfDate = -1, $dateFrom = '', $dateTo = '') {

		if ($numberOfDate == -1) {
			$numberOfDate = 7;
		}

		if ($dateFrom == '') {
			$dateFrom 	= PhocaDate::getCurrentDate($numberOfDate);
		}
		if ($dateTo == '') {
			$dateTo 	= PhocaDate::getCurrentDate();
		}

		$db		= Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class);
		$q = 'SELECT COUNT(DISTINCT(a.user_id)) FROM #__phocacart_orders AS a WHERE a.published = 1';
		$q .= ' AND DATE(a.date) >= '.$db->quote($dateFrom).' AND DATE(a.date) <= '.$db->quote($dateTo);

		$whereOrderStatus = '';
		if (!Statistics::setWhereByOrderStatus($whereOrderStatus)) {
			return 0;
		}
		if ($whereOrderStatus != '') {
			$q .= 'AND '.$whereOrderStatus;
		}

		$db->setQuery($q);
		$count = $db->loadRow();

		if (isset($count[0]) && (int)$count[0] != 0) {
			return Statistics::abreviateNumbers($count[0]);
		}
		return 0;
	}

	public function getAmountOfOrders($numberOfDate = -1, $dateFrom = '', $dateTo = '') {


		if ($numberOfDate == -1) {
			$numberOfDate = 7;
		}



		if ($dateFrom == '') {
			$dateFrom 	= PhocaDate::getCurrentDate($numberOfDate);
		}
		if ($dateTo == '') {
			$dateTo 	= PhocaDate::getCurrentDate();
		}
		$db		= Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class);
		$q = ' SELECT SUM(t.amount) FROM #__phocacart_orders AS a';
		$q .= ' LEFT JOIN #__phocacart_order_total AS t ON a.id = t.order_id';
		$q .= ' WHERE a.published = 1';
		$q .= ' AND t.type = '.$db->quote('brutto');
		$q .= ' AND DATE(a.date) >= '.$db->quote($dateFrom).' AND DATE(a.date) <= '.$db->quote($dateTo);

		$whereOrderStatus = '';
		if (!Statistics::setWhereByOrderStatus($whereOrderStatus)) {
			return 0;
		}
		if ($whereOrderStatus != '') {
			$q .= 'AND '.$whereOrderStatus;
		}

		$db->setQuery($q);
		$count = $db->loadRow();
		if (isset($count[0]) && (int)$count[0] != 0) {
			return $this->abreviateNumbers($count[0]);
		}
		return 0;
	}

	/*
	 * http://stackoverflow.com/questions/13049851/php-number-abbreviator
	 */

	public function abreviateNumbers($value) {

		$abbreviations = array(12 => 'T', 9 => 'B', 6 => 'M', 3 => 'K', 0 => '');
		foreach($abbreviations as $exponent => $abbreviation) {
			if($value >= pow(10, $exponent)) {
				//return round(floatval($value / pow(10, $exponent))).$abbreviation;
				return round(floatval($value / pow(10, $exponent)),1).$abbreviation;
			}
		}
	}


	/*
	 * changes the $whereStatus variable
	 * return true or false, if false, this will influence whole sql query which will be completely ignored
	 */
	public static function setWhereByOrderStatus(&$whereStatus) {

		$paramsC					= Utils::getComponentParameters();
		$statistics_order_status	= $paramsC->get( 'statistics_order_status', array(-1) );

		if (in_array(-1, $statistics_order_status)) {
			// All order statuses are set in statistics, where clause not needed
			return true;
		} else if (in_array(0, $statistics_order_status)) {
			// No status selected, no statistics, where clause not needed
			return false;
		} else {
			// Only some statuses selected, so where clause changed
			$whereStatus = 'a.status_id IN ('.implode(',', $statistics_order_status).')';
			return true;
		}
		return false;
	}
}
?>
