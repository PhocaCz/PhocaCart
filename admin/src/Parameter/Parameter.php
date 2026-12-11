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
namespace Phoca\Component\Phocacart\Administrator\Parameter;



defined('_JEXEC') or die();
use Phoca\Component\Phocacart\Administrator\Ordering\Ordering;
use Phoca\Component\Phocacart\Administrator\Product\Product;
use Phoca\Component\Phocacart\Administrator\Render\RenderStyle;
use Phoca\Component\Phocacart\Administrator\Route\Route as PhocaRoute;
use Phoca\Component\Phocacart\Administrator\Text\Text as PhocaText;
use Phoca\Component\Phocacart\Administrator\Utils\UtilsSettings;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Language\Text;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Router\Route;
use Phoca\Component\Phocacart\Administrator\Container\Container;
use Phoca\Component\Phocacart\Administrator\I18n\I18nHelper;

class Parameter
{

	private static $parameter			= [];
	/*
	 * PARAMETERS (group for each parameter values)
	 */
	public static function getAllParametersSelectBox($name, $id, $active, $attr = 'class="form-select"', $order = 'id', $selectText = 0 ) {

		$db = Factory::getContainer()->get('DatabaseDriver');
		$query = 'SELECT a.id AS value, a.title AS text'
				.' FROM #__phocacart_parameters AS a'
				//.' WHERE a.type ='.(int)$type
				.' ORDER BY '. $order;
		$db->setQuery($query);
		$parameters = $db->loadObjectList();

		//if (!empty($parameters) && $selectText == 1) {
		if ($selectText == 1) {
			array_unshift($parameters, HTMLHelper::_('select.option', '', '- ' . Text::_('COM_PHOCACART_SELECT_PARAMETER') . ' -', 'value', 'text'));
		}

		$paramsO = HTMLHelper::_('select.genericlist', $parameters, $name, $attr, 'value', 'text', $active, $id);

		return $paramsO;
	}


	public static function getAllParameters($key = 'id', $ordering = 1, $lang = ''): array
	{
		$keyP = $key . ':' . $ordering . ':' . $lang;

		if(!array_key_exists($keyP, self::$parameter)) {
			$db = Factory::getContainer()->get('DatabaseDriver');
			$orderingText = Ordering::getOrderingText($ordering, 12);

			$where = [];
			$join = [];

			//if (I18nHelper::useI18n()) {
				$columns = 'pp.id, '.I18nHelper::sqlCoalesce(['title', 'alias', 'description', 'title_header'], 'pp').', pp.image,'
					. ' pp.limit_count, pp.link_type';
				$join[] = I18nHelper::sqlJoin('#__phocacart_parameters_i18n', 'pp');
			/*} else {
				$columns = 'pp.id, pp.title, pp.title_header, pp.image, pp.alias, pp.description, pp.limit_count, pp.link_type';
			}*/

			$where[] = ' pp.published = 1';
			if ($lang != '' && $lang != '*') {
				$where[] = UtilsSettings::getLangQuery('pp.language', $lang);
			}

			$q = ' SELECT DISTINCT ' . $columns
				. ' FROM  #__phocacart_parameters AS pp'
				. ' ' . implode(' ', $join)
				. ' WHERE ' . implode(' AND ', $where)
				. ' ORDER BY ' . $orderingText;

			$db->setQuery($q);


			try {
				self::$parameter[$keyP] = $db->loadObjectList($key);
			} catch (\Exception $e) {
				Factory::getApplication()->enqueueMessage(Text::sprintf('JLIB_DATABASE_ERROR_FUNCTION_FAILED', $e->getCode(), $e->getMessage()), 'error');
				return [];
			}
		}

		return self::$parameter[$keyP];
	}


	/*
	 * PARAMETER VALUES (stored in products) Field PhocacartParameterValues
	 */
	public static function getParameterValues($itemId, $parameterId, $select = 0) {
		$db = Factory::getContainer()->get('DatabaseDriver');

		if ($select == 1) {
			$query = 'SELECT r.parameter_value_id';
		} else if ($select == 2){
			/*if (I18nHelper::useI18n()) {
				$query = 'SELECT a.id, coalesce(i18n.alias, a.alias) as alias ';
			} else {
				$query = 'SELECT a.id, a.alias ';
			}*/

			$columns = 'a.id, ' . I18nHelper::sqlCoalesce(['alias']);
			$query = 'SELECT ' . $columns;

		} else {
			/*if (I18nHelper::useI18n()) {
				$query = 'SELECT a.id, coalesce(i18n.title, a.title) as title, coalesce(i18n.alias, a.alias) as alias, a.type, a.display_format';
			} else {
				$query = 'SELECT a.id, a.title, a.alias, a.type, a.display_format';
			}*/

			$columns = 'a.id, ' . I18nHelper::sqlCoalesce(['title', 'alias']) . ', a.type, a.display_format';
			$query = 'SELECT ' . $columns;

		}
		$query .= ' FROM #__phocacart_parameter_values AS a'
				.' LEFT JOIN #__phocacart_parameter_values_related AS r ON a.id = r.parameter_value_id'
				.' LEFT JOIN #__phocacart_parameters AS p ON a.parameter_id = p.id'
				. I18nHelper::sqlJoin('#__phocacart_parameter_values_i18n')
				.' WHERE r.item_id = '.(int) $itemId
				.' AND p.id = '.(int) $parameterId
                .' ORDER BY a.id';
		$db->setQuery($query);


		if ($select == 1) {
			$params = $db->loadColumn();
		} else {
			$params = $db->loadObjectList();
		}

		return $params;
	}

	/*
	 * PARAMETER VALUES (stored in submitted items) Field PhocacartParameterValuesSumbitItems
	 */
	public static function getParameterValuesSubmitItems($itemId, $parameterId, $select = 0) {

		$db = Factory::getContainer()->get('DatabaseDriver');

		$query = 'SELECT a.items_parameter';
		$query .= ' FROM #__phocacart_submit_items AS a'
				.' WHERE a.id = '.(int) $itemId
                .' ORDER BY a.id';
		$db->setQuery($query);
		$items = $db->loadResult();

		if (!empty($items)) {
			$itemsA = json_decode($items, true);

			if (isset($itemsA[$parameterId])){
				return $itemsA[$parameterId];
			}
		}

		return array();
	}

	/*
	 * We don't need to care about parameter_id here as parameter_value_id is unique indepentend to its parameter group
	 */

	public static function getParameterValuesByIds($cids) {

		$db = Factory::getContainer()->get('DatabaseDriver');
        if ($cids != '') {//cids is string separated by comma

            $query = 'SELECT pvr.parameter_value_id FROM #__phocacart_parameter_values AS a'
                //.' LEFT JOIN #__phocacart AS f ON f.id = r.item_id'
                . ' LEFT JOIN #__phocacart_parameter_values_related AS pvr ON a.id = pvr.parameter_value_id'
                . ' AND pvr.item_id IN (' . $cids . ')'
                . ' ORDER BY a.id';

            $db->setQuery($query);
            $tags = $db->loadColumn();
            $tags = array_unique($tags);

            return $tags;
        }
        return array();
	}

	/*
	 * PARAMETER VALUES (stored in products) Field PhocacartParameterValues
	 */
	public static function getAllParameterValuesSelectBox($name, $id, $parameterId, $activeArray, $attributes = '', $order = 'a.id') {

		$db = Factory::getContainer()->get('DatabaseDriver');
		$query = 'SELECT a.id AS value, a.title AS text'
				.' FROM #__phocacart_parameter_values AS a'
				.' LEFT JOIN #__phocacart_parameters AS p ON a.parameter_id = p.id'
				.' WHERE p.id = '.(int) $parameterId
				.' ORDER BY '. $order;


		$db->setQuery($query);
		$parameters = $db->loadObjectList();

		$parametersO = HTMLHelper::_('select.genericlist', $parameters, $name, $attributes, 'value', 'text', $activeArray, $id);

		return $parametersO;
	}

	/*
	 * PARAMETER VALUES (stored in products) Field PhocacartParameterValues
	 * administrator/components/com_phocacart/src/Field/phocacartitem.php 1547 // Load Parameter Values for Parameters
	 */
	public static function getAllParameterValuesList($parameterId, $order = 'a.id') {

		$db = Factory::getContainer()->get('DatabaseDriver');
		$query = 'SELECT a.id AS value, a.title AS text'
				.' FROM #__phocacart_parameter_values AS a'
				.' LEFT JOIN #__phocacart_parameters AS p ON a.parameter_id = p.id'
				.' WHERE p.id = '.(int) $parameterId
				.' ORDER BY '. $order;


		$db->setQuery($query);
		$parameters = $db->loadObjectList();

		return $parameters;
	}

	public static function storeParameterValues($parameterValuesArray, $itemId, $parameterId) {

		if ((int)$itemId > 0 && (int)$parameterId > 0) {
			$db = Factory::getContainer()->get('DatabaseDriver');
			$query = ' DELETE '
					.' FROM #__phocacart_parameter_values_related'
					.' WHERE item_id = '. (int)$itemId
                    .' AND parameter_id = '.(int)$parameterId;
			$db->setQuery($query);
			$db->execute();


			if (!empty($parameterValuesArray)) {

				$values 		= [];
				$valuesString 	= '';

				foreach($parameterValuesArray as $k => $v) {
					$values[] = ' ('.(int)$itemId.', '.(int)$v.', '.(int)$parameterId.')';
				}

				if (!empty($values)) {
					$valuesString = implode(',', $values);

					$query = ' INSERT INTO #__phocacart_parameter_values_related (item_id, parameter_value_id, parameter_id)'
								.' VALUES '.(string)$valuesString;

					$db->setQuery($query);
					$db->execute();

				}
			}
		}

	}

	public static function getAllParameterValues($parameterId, $ordering = 1, $onlyAvailableProducts = 0, $lang = '', $filterProducts = array() , $limitCount = -1) {

	/*	$db 			= Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class);
		$orderingText 	= Ordering::getOrderingText($ordering, 12);

		$query = 'SELECT t.id, t.title, t.alias FROM #__phocacart_tags AS t WHERE t.published = 1 ORDER BY '.$orderingText;
		$db->setQuery($query);
		$tags = $db->loadObjectList();

		return $tags;*/

        $wheres		= [];
        $lefts		= [];
		$related    = '#__phocacart_parameter_values_related';



		$db 			= Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class);
		$orderingText 	= Ordering::getOrderingText($ordering, 13);


		$columns		= 'pv.id, pv.count_products';
       /* if (I18nHelper::useI18n()) {
            $columns .= ', coalesce(i18n_pv.title, pv.title) as title, coalesce(i18n_pv.alias, pv.alias) as  alias';
        } else {
            $columns   .= ', pv.title, pv.alias';
        }*/
		$columns .= I18nHelper::sqlCoalesce(['title', 'alias'], 'pv', '', '', ',');

		/*$groupsFull		= $columns;
		$groupsFast		= 'm.id';
		$groups			= UtilsSettings::isFullGroupBy() ? $groupsFull : $groupsFast;*/

		$wheres[]	= ' pp.published = 1';// Parameter (parameter group)
		$wheres[]	= ' pv.published = 1';// Parameter Value

		$productTableAdded = 0;

		if ($onlyAvailableProducts == 1) {

			if ($lang != '' && $lang != '*') {
				$wheres[] 	= UtilsSettings::getLangQuery('p.language', $lang);
			}

			$lefts[] = ' #__phocacart_parameter_values_related AS pr ON pr.parameter_value_id = pv.id';
			$lefts[] = ' #__phocacart_products AS p ON pr.item_id = p.id';
			$productTableAdded = 1;
			$rules = Product::getOnlyAvailableProductRules();
			$wheres = array_merge($wheres, $rules['wheres']);
			$lefts	= array_merge($lefts, $rules['lefts']);

		} else {

			if ($lang != '' && $lang != '*') {
				$wheres[] 	= UtilsSettings::getLangQuery('pv.language', $lang);
				$lefts[] 	= ' #__phocacart_parameter_values_related AS pr ON pr.parameter_value_id = pv.id';
				$lefts[] 	= ' #__phocacart_products AS p ON pr.item_id = p.id';
				$productTableAdded = 1;
			}
		}

		if (!empty($filterProducts)) {
			$productIds = implode (',', $filterProducts);
			$wheres[]	= 'p.id IN ('.$productIds.')';
			if ($productTableAdded == 0) {
                $lefts[] 	= ' #__phocacart_parameter_values_related AS pr ON pr.parameter_value_id = pv.id';
				$lefts[] 	= ' #__phocacart_products AS p ON pr.item_id = p.id';
            }
		}

		if ($limitCount > -1) {
			$wheres[]	= 'pv.count_products > '.(int)$limitCount;
		}

		$lefts[] 	= ' #__phocacart_parameters AS pp ON pv.parameter_id = pp.id';
		$wheres[] 	= 'pp.id = '.(int)$parameterId;

		$q = ' SELECT DISTINCT '.$columns
			.' FROM  #__phocacart_parameter_values AS pv'
			. (!empty($lefts) ? ' LEFT JOIN ' . implode( ' LEFT JOIN ', $lefts ) : '')
			. I18nHelper::sqlJoin('#__phocacart_parameter_values_i18n', 'pv')
			. (!empty($wheres) ? ' WHERE ' . implode( ' AND ', $wheres ) : '')
			//.' GROUP BY '.$groups
			.' ORDER BY '.$orderingText;

		$db->setQuery($q);

		$items = $db->loadObjectList();


		return $items;
	}

	public static function options($type = 0) {


		$db = Factory::getContainer()->get('DatabaseDriver');

       //build the list of categories
		$query = 'SELECT a.title AS text, a.id AS value'
		. ' FROM #__phocacart_parameters AS a'
		. ' WHERE a.published = 1'
		. ' ORDER BY a.ordering';
		$db->setQuery( $query );
		$items = $db->loadObjectList();

		return $items;

	}

    public static function getActiveParameterValues($items, $ordering) {


		$db     = Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class);
	    $o      = [];
        $wheres = [];
        $ordering = Ordering::getOrderingText($ordering, 13);//pv
        if (!empty($items)) {
            foreach ($items as $k => $v) {
               // $wheres[] = '( pp.alias = ' . $db->quote($k) . ' AND pv.id IN (' . $v . ') )';

				$wheres[] = '( '.I18nHelper::sqlCoalesce(['alias'], 'pp', '', '', '', '', true).' = ' . $db->quote($k) . ' AND '.I18nHelper::sqlCoalesce(['id'], 'pv', '', '', '', '', true).' IN (' . $v . ') )';
            }

            if (!empty($wheres)) {
                // FULL GROUP BY GROUP_CONCAT(DISTINCT o.title) AS title
               /* $q = 'SELECT DISTINCT CONCAT(pv.id, \'-\', pv.alias) AS alias, pv.title, pp.alias  AS parameteralias, pp.title AS parametertitle FROM #__phocacart_parameter_values AS pv'
                    . ' LEFT JOIN #__phocacart_parameters AS pp ON pp.id = pv.parameter_id'
                    . (!empty($wheres) ? ' WHERE ' . implode(' OR ', $wheres) : '')
                    . ' GROUP BY pp.alias, pv.alias, pv.title'
                    . ' ORDER BY ' . $ordering;*/

				$q = 'SELECT DISTINCT '
					.I18nHelper::sqlCoalesce(['alias'], 'pv', '', 'concatid').', '
					.I18nHelper::sqlCoalesce(['title'], 'pv').', '
					.I18nHelper::sqlCoalesce(['alias'], 'pp', 'parameter').', '
					.I18nHelper::sqlCoalesce(['title'], 'pp', 'parameter')

					.' FROM #__phocacart_parameter_values AS pv'
					.' LEFT JOIN #__phocacart_parameters AS pp ON pp.id = pv.parameter_id'

					. I18nHelper::sqlJoin('#__phocacart_parameters_i18n', 'pp')
					. I18nHelper::sqlJoin('#__phocacart_parameter_values_i18n', 'pv')
					. (!empty($wheres) ? ' WHERE ' . implode(' AND ', $wheres) : '')
                	. ' GROUP BY pp.alias, pv.alias, pv.title'
                	. ' ORDER BY ' . $ordering;

                $db->setQuery($q);
                $o = $db->loadAssocList();
            }
        }
        return $o;
    }


	public static function getParametersRendered($itemId, $type = 0, $separator = '') {

	    if ($type == 0) {
			return false;
		}

	    $o 			= [];
	    $parameters = self::getAllParameters();
	    $s      	= RenderStyle::getStyles();

	    if (!empty($parameters)) {
			foreach ($parameters as $k => $v) {
				if((int)$v->id) {


					$parameterValues = self::getParameterValues($itemId, (int)$v->id);
					if (!empty($parameterValues)) {
						$o[] = '<h3>'.$v->title.'</h3>';
						$o2 = [];
						foreach ($parameterValues as $k2 => $v2) {

							$title = '';
							if ($v->link_type == 1) {
								if ($v2->id > 0 && $v->alias != '' && $v2->alias != '') {
									$title = '<a href="'.Route::_(PhocaRoute::getItemsRoute('', '', PhocaText::filterValue($v->alias, 'alphanumeric'), PhocaText::filterValue((int)$v2->id . '-' . $v2->alias, 'text'))).'">'.$v2->title.'</a>';
								}

							} else {
								$title = $v2->title;
							}

							$o2[$k2] = '<span class="'.$s['c']['label.label-info'] .'">'.$title.'</span>';
						}
						$o[] = implode($separator, $o2);
						$o[] = '<div class="ph-cb"></div>';
					}
				}
	    	}
	    }

	    return implode('', $o);
	}

	public static function getParameterValuesByProductId($id, $includeAlias = 0) {

		$db = Factory::getContainer()->get('DatabaseDriver');

        $query = 'SELECT v.title as parametervaluetitle, v.alias as parametervaluealias, p.id as parameterid, p.title as parametertitle, p.alias as parameteralias FROM #__phocacart_parameter_values AS v'
            //.' LEFT JOIN #__phocacart AS f ON f.id = r.item_id'
            . ' LEFT JOIN #__phocacart_parameter_values_related AS pvr ON v.id = pvr.parameter_value_id'
            . ' LEFT JOIN #__phocacart_parameters AS p ON p.id = pvr.parameter_id'
            . ' WHERE pvr.item_id = '.(int)$id
            . ' ORDER BY pvr.item_id';
        $db->setQuery($query);
        $params = $db->loadAssocList();
        $paramsA = [];

        if (!empty($params)) {
			$i = 0;
            foreach($params as $k => $v) {

                if (isset($v['parameteralias']) && $v['parameteralias'] != '') {
                    $id = $v['parameteralias'];

					if ($includeAlias == 1) {
						$paramsA[$id][$i]['title'] = $v['parametervaluetitle'];
						$paramsA[$id][$i]['alias'] = $v['parametervaluealias'];
					} else {
						$paramsA[$id][] = $v['parametervaluetitle'];
					}
					$i++;
                }
            }
        }

        return $paramsA;
	}

	public static function prepareBatchForm(Form $form)
	{
		$parameters = self::getAllParameters();

		if (!$parameters) {
			return true;
		}

		// Creating the dom
		$xml        = new \DOMDocument('1.0', 'UTF-8');
		$fieldsNode = $xml->appendChild(new \DOMElement('form'))->appendChild(new \DOMElement('fields'));
		$fieldsNode->setAttribute('name', 'batch');
		$fieldsNode = $fieldsNode->appendChild(new \DOMElement('fields'));
		$fieldsNode->setAttribute('name', 'parameters');
		$fieldset = $fieldsNode->appendChild(new \DOMElement('fieldset'));
		$fieldset->setAttribute('name', 'params');

		foreach ($parameters as $parameter) {
			try {
				$node = $fieldset->appendChild(new \DOMElement('field'));
				$node->setAttribute('name', 'add_' . $parameter->id);
				$node->setAttribute('type', 'PhocaCartParameterValues');
				$node->setAttribute('parameterid', $parameter->id);
				$node->setAttribute('label', Text::sprintf('COM_PHOCACART_BATCH_PARAMETERS_ADD', $parameter->title));
				$node->setAttribute('showon', '_parameters:1');
				$node->setAttribute('multiple', 'true');
				$node->setAttribute('layout', 'joomla.form.field.list-fancy-select');

				$node = $fieldset->appendChild(new \DOMElement('field'));
				$node->setAttribute('name', 'remove_' . $parameter->id);
				$node->setAttribute('type', 'PhocaCartParameterValues');
				$node->setAttribute('parameterid', $parameter->id);
				$node->setAttribute('label', Text::sprintf('COM_PHOCACART_BATCH_PARAMETERS_REMOVE', $parameter->title));
				$node->setAttribute('showon', '_parameters:1');
				$node->setAttribute('multiple', 'true');
				$node->setAttribute('layout', 'joomla.form.field.list-fancy-select');
			}
			catch (\Exception $e) {
				Factory::getApplication()->enqueueMessage($e->getMessage(), 'error');
			}
		}

		$form->load($xml->saveXML());

		return true;
	}

	public static function addParameterValues(array $parameterValues, int $itemId, int $parameterId): void
	{
		if (!$parameterValues) {
			return;
		}

		$db     = Container::getDbo();
		$values = [];
		foreach ($parameterValues as $valueId) {
			$values[] = ' (' . $itemId . ', ' . (int) $valueId . ', ' . $parameterId . ')';
		}

		$query = 'INSERT IGNORE INTO #__phocacart_parameter_values_related (item_id, parameter_value_id, parameter_id)'
			. ' VALUES ' . implode(',', $values);

		$db->setQuery($query);
		$db->execute();
	}

	public static function removeParameterValues(array $parameterValues, int $itemId): void
	{
		if (!$parameterValues) {
			return;
		}

		$db     = Container::getDbo();

		$query = 'DELETE FROM #__phocacart_parameter_values_related WHERE item_id = ' . $itemId . ' AND parameter_value_id IN (' . implode(',',$parameterValues) . ')';

		$db->setQuery($query);
		$db->execute();
	}
}

