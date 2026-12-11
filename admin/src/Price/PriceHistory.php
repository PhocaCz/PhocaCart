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
namespace Phoca\Component\Phocacart\Administrator\Price;



defined('_JEXEC') or die();
use Phoca\Component\Phocacart\Administrator\Statistics\Statistics;
use Phoca\Component\Phocacart\Administrator\Text\Text as PhocaText;
use Phoca\Component\Phocacart\Administrator\Utils\Utils;
use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

class PriceHistory
{

	public static function storePriceHistoryById($productId, $price, $type = 0) {

		$date		= Factory::getDate();
		$dateNow 	= $date->toSql();

		$db = Factory::getContainer()->get('DatabaseDriver');

		$query = 'SELECT a.id, a.price, a.date'
				.' FROM #__phocacart_product_price_history AS a'
			    .' WHERE a.product_id = '.(int) $productId
                .' AND a.type IN (0,1)' // All except the bulk price history
				.' AND a.date = (SELECT MAX(date) FROM #__phocacart_product_price_history WHERE product_id = '.(int)$productId.' AND type IN (0,1))'
				.' ORDER BY a.id';

		$db->setQuery($query);
		$history = $db->loadAssoc();



		$price		= Utils::replaceCommaWithPoint($price);
        $price      = PhocaText::filterValue($price, 'float');

		if (isset($history['price']) && $history['price'] == $price) {
			// Do nothing
		} else if (isset($history['date']) && isset($history['id'])) {

			$dateDb2 	= HTMLHelper::_('date', $history['date'], 'Y-m-d');
			$dateNow2	= HTMLHelper::_('date', $dateNow , 'Y-m-d');
			if ($dateDb2 == $dateNow2) {
				$query = ' UPDATE #__phocacart_product_price_history SET price = '.$db->quote($price) . ', type = '.(int)$type
						.' WHERE id = '.(int)$history['id'];
				$db->setQuery($query);
				$db->execute();
			} else {
				$query = ' INSERT INTO #__phocacart_product_price_history (product_id, date, price, type)'
					.' VALUES ('.(int)$productId.', NOW(), '.$db->quote($price).', '.(int)$type.');';
				$db->setQuery($query);
				$db->execute();
			}
		} else if (empty($history)) {
			$query = ' INSERT INTO #__phocacart_product_price_history (product_id, date, price, type)'
					.' VALUES ('.(int)$productId.', NOW(), '.$db->quote($price).', '.(int)$type.');';
			$db->setQuery($query);
			$db->execute();
		}

		return true;
	}

	/*
	 * Difference to automatic way of adding history prices:
	 * custom - the same price can be used for more dates - we don't ask for latest date
	 * automatic - when the same price then is is not written to database - we ask for latest date so we can compare and detect
	 *             that the latest price is the same and in such case we don't add it to the database
	 */
	public static function storePriceHistoryCustomById($data, $productId, $type = 0) {

		$db 				= Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class);
		$notDeleteIds 		= [];


		if (!empty($data)) {

		    $i = 1;
			foreach ($data as $k => $v) {


				if (isset($v['date']) && isset($v['price']) && (float)$v['price'] > 0) {
					$date		= Factory::getDate($v['date']);
					$dateDb 	= $date->toSql();

					$query = 'SELECT a.id'
					.' FROM #__phocacart_product_price_history AS a'
					.' WHERE a.product_id = '.(int) $productId
                    .' AND a.type IN (0,1)' // All except the bulk price history
					.' AND DATE_FORMAT(a.date, \'%Y-%m-%d\') = DATE_FORMAT('.$db->quote($dateDb).', \'%Y-%m-%d\')'
					.' ORDER BY a.id';
					$db->setQuery($query);
					$history = $db->loadAssocList();

					// Remove duplicates
					if (!empty($history)) {
						foreach($history as $k2 => $v2) {
							if ((int)$k2 > 0 && (int)$v2['id'] > 0) {
								$query = ' DELETE '
								.' FROM #__phocacart_product_price_history'
								.' WHERE product_id = '. (int)$productId
								.' AND id = '.(int)$v2['id']
                                .' AND type IN (0,1)';
								$db->setQuery($query);
								$db->execute();
							}
						}
					}

					if (isset($history[0]['id']) && (int)$history[0]['id']) {
						$query = ' UPDATE #__phocacart_product_price_history SET price = '.$db->quote($v['price']) . ', type = '.(int)$type. ', ordering = '.$i
						.' WHERE id = '.(int)$history[0]['id'];
						$db->setQuery($query);
						$db->execute();

						$i++;
						$notDeleteIds[]	= (int)$history[0]['id'];

					} else {

						$query = ' INSERT INTO #__phocacart_product_price_history (product_id, date, price, type, ordering)'
							.' VALUES ('.(int)$productId.', '.$db->quote($dateDb).', '.$db->quote($v['price']).', '.(int)$v['type'].', '.$i.');';
						$db->setQuery($query);
						$db->execute();

						$i++;
						$newIdA 		= $db->insertid();
						$notDeleteIds[]	= (int)$newIdA;
					}
				}

			}


			// Remove all ids except the active
			if (!empty($notDeleteIds)) {
				$notDeleteIdsString = implode(',', $notDeleteIds);
				$query = ' DELETE '
						.' FROM #__phocacart_product_price_history'
						.' WHERE product_id = '. (int)$productId
						.' AND id NOT IN ('.$notDeleteIdsString.')'
                        .' AND type IN (0,1)';

			} else {
				$query = ' DELETE '
						.' FROM #__phocacart_product_price_history'
						.' WHERE product_id = '. (int)$productId
                        .' AND type IN (0,1)';
			}
			$db->setQuery($query);
			$db->execute();



			return true;
		} else {

		    $query = ' DELETE '
						.' FROM #__phocacart_product_price_history'
						.' WHERE product_id = '. (int)$productId
                        .' AND type IN (0,1)';
		    $db->setQuery($query);
			$db->execute();

			return true;
        }
		return false;
	}

	public static function storePriceHistoryBulkPriceById($productId, $price, $priceOriginal, $bulkId, $currentPrice, $currentPriceOriginal, $type) {

	    $db         = Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class);
		$date		= Factory::getDate();
		$dateNow 	= $date->toSql();



		$query = ' INSERT INTO #__phocacart_product_price_history (product_id, date, price, price_original, bulk_id, current_price, current_price_original, type)'
					.' VALUES ('.(int)$productId.', NOW(), '.$db->quote($price).', '.$db->quote($priceOriginal).', '.(int)$bulkId.', '.$db->quote($currentPrice).', '.$db->quote($currentPriceOriginal).', '.(int)$type.');';
		$db->setQuery($query);
		$db->execute();


		return true;
	}

	public static function getPriceHistoryById($productId, $limit = 10, $admin = 0) {

		$date		= Factory::getDate();
		$dateNow 	= $date->toSql();
		$db 		= Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class);


		$query = 'SELECT a.id, a.product_id, a.price, a.date'
				.' FROM #__phocacart_product_price_history AS a'
			    .' WHERE a.product_id = '.(int) $productId
                .' AND a.type IN (0,1)' // All except the bulk price history
				.' ORDER BY a.date DESC';// set latest e.g. 10 items
		if ((int)$limit > 0 ) {
			$query .= ' LIMIT '.(int)$limit;
		}

		$db->setQuery($query);
		$history = $db->loadAssocList();

		if ($admin == 1) {
			return $history;
		}

		// We need to get the outcome from latest to history so we get the e.g. latest 10 items
		// but for displaying we need to start from start
		$history = array_reverse($history);



		$query = 'SELECT a.price'
				.' FROM #__phocacart_products AS a'
			    .' WHERE a.id = '.(int) $productId
				.' ORDER BY a.id';

		$db->setQuery($query);
		$todayDb = $db->loadAssoc();
		$today	= [];
		if (isset($todayDb['price']) && $todayDb['price'] > 0) {
			$today[0]['id'] 	= 0;
			$today[0]['date']	= $dateNow;
			$today[0]['price']	= $todayDb['price'];

		}

		// Join today with price history
		$c = count($history);
		$c--;
		if (isset($history[$c]['date'])) {
			$dateDb2 	= HTMLHelper::_('date', $history[$c]['date'], 'Y-m-d');
			$dateNow2	= HTMLHelper::_('date', $dateNow , 'Y-m-d');
			// Date in price history is the same like today's price, so take today's price
			if ($dateDb2 == $dateNow2 && isset($history[$c])) {
				unset($history[$c]);
			}
		}

		if (!empty($history) && !empty($today)) {
			$new = array_merge($history, $today);
		} else if (empty($history) && !empty($today)) {
			$new = $today;
		} else if (!empty($history) && empty($today)) {
			$new = $history;
		} else {
			$new = [];
		}

		// correct the count of items in case the current date was added to the prict history list
		$c2 = count($new);
		if ($c2 > $limit && isset($new[0])) {
			unset($new[0]);
		}

		return $new;
	}


	public static function getPriceHistoryChartById($productId, $currencyRate = 0) {

		$data = [];
		$dataX = $dataY = [];
		$history = self::getPriceHistoryById($productId);

		if (!empty($history)) {
			foreach($history as $k => $v) {

                $price =  $v['price'];
                if ($currencyRate > 0) {
                    $price = $v['price'] * $currencyRate;
                }
				$dataY[] = (float) $price;
				$dataX[] = (string) HTMLHelper::_('date', $v['date'] , Text::_('DATE_FORMAT_LC3'));
			}
		}

		$data['x'] = $dataX;
		$data['y'] = $dataY;

		if (!empty($data['x']) && !empty($data['y'])) {
			$s = new Statistics();

			$s->renderChartJsLine2('phChartAreaLine', $data['y'], Text::_('COM_PHOCACART_PRICE'), $data['x']);
			$s->setFunction('phChartAreaLine', 'Line');
			$s->renderFunctions();
			return true;
		}
		return false;
	}

}
