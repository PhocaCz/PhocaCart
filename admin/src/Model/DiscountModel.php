<?php
/* @package Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */
namespace Phoca\Component\Phocacart\Administrator\Model;



defined( '_JEXEC' ) or die();

use Phoca\Component\Phocacart\Administrator\Discount\DiscountCart;
use Phoca\Component\Phocacart\Administrator\Group\Group;
use Phoca\Component\Phocacart\Administrator\Price\Price;
use Phoca\Component\Phocacart\Administrator\Utils\Utils;
use Joomla\CMS\Form\FormFactoryInterface;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\CMS\MVC\Model\AdminModel;
use Joomla\CMS\Table\Table;
use Joomla\CMS\Factory;
use Joomla\CMS\Application\ApplicationHelper;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\Utilities\ArrayHelper;
use Phoca\Component\Phocacart\Administrator\Dispatcher\EventDispatcher;
use Phoca\Component\Phocacart\Administrator\I18n\I18nAdminModelTrait;
use Phoca\Component\Phocacart\Administrator\MVC\Model\AdminModelTrait;

class DiscountModel extends AdminModel
{
	use I18nAdminModelTrait, AdminModelTrait;

	protected	$option 		= 'com_phocacart';
	protected 	$text_prefix	= 'com_phocacart';
	protected $context = 'com_phocacart.discount';

	public function __construct($config = [], MVCFactoryInterface $factory = null, FormFactoryInterface $formFactory = null)
	{
		parent::__construct($config, $factory, $formFactory);

		$this->i18nTable = '#__phocacart_discounts_i18n';
		$this->i18nFields = [
			'title',
			'alias',
			'description',
		];
	}

	public function getTable($type = 'Discount', $prefix = 'Table', $config = array()) {
		return Factory::getApplication()->bootComponent('com_phocacart')->getMVCFactory()->createTable($type, $prefix, $config);
	}

	public function getForm($data = array(), $loadData = true) {
		$form = $this->loadForm('com_phocacart.phocacartdiscount', 'discount', array('control' => 'jform', 'load_data' => $loadData));
        return $this->prepareI18nForm($form);
	}

	protected function loadFormData() {
		$data = Factory::getApplication()->getUserState('com_phocacart.edit.phocacartdiscount.data', array());
		if (empty($data)) {
			$data = $this->getItem();
			$this->loadI18nItem($data);
		}
		return $data;
	}

	public function getItem($pk = null) {
		if ($item = parent::getItem($pk)) {
			$item->discount	= Price::cleanPrice($item->discount);
		}
		return $item;
	}

	protected function prepareTable($table) {
// jimport('joomla.filter.output');
		$table->title		= htmlspecialchars_decode($table->title, ENT_QUOTES);
		$table->alias		= ApplicationHelper::stringURLSafe((string)$table->alias);

		if (empty($table->alias)) {
			$table->alias = ApplicationHelper::stringURLSafe((string)$table->title);
		}

		$table->valid_from 				= Utils::getDateFromString($table->valid_from);
		$table->valid_to 				= Utils::getDateFromString($table->valid_to);


		$table->quantity_from			= Utils::getIntFromString($table->quantity_from);
		$table->total_amount	= Utils::replaceCommaWithPoint($table->total_amount);
		$table->discount		= Utils::replaceCommaWithPoint($table->discount);

		if (empty($table->id)) {
			// Set ordering to the last item if not set
			if (empty($table->ordering)) {
				$db = Factory::getContainer()->get('DatabaseDriver');
				$db->setQuery('SELECT MAX(ordering) FROM #__phocacart_discounts');
				$max = $db->loadResult();

				$table->ordering = $max+1;
			}
		}
	}

	public function save($data)
	{
		$i18nData = $this->prepareI18nData($data);
		$table = $this->getTable();

		if ((!empty($data['tags']) && $data['tags'][0] != ''))
		{
			$table->newTags = $data['tags'];
		}

		if (empty($data['group'])) {
			$data['group'] = [];
		}

		$key = $table->getKeyName();
		$pk = (!empty($data[$key])) ? $data[$key] : (int) $this->getState($this->getName() . '.id');
		$isNew = true;

		// Include the content plugins for the on save events.
		PluginHelper::importPlugin('content');

		// Allow an exception to be thrown.
		try
		{
			// Load the row if saving an existing record.
			if ($pk > 0)
			{
				$table->load($pk);
				$isNew = false;
			}

			// Bind the data.
			if (!$table->bind($data))
			{
				$this->setError($table->getError());

				return false;
			}

			// Prepare the row for saving
			$this->prepareTable($table);

			// Check the data.
			if (!$table->check())
			{
				$this->setError($table->getError());
				return false;
			}

			// Trigger the onContentBeforeSave event.
			$result = EventDispatcher::dispatchBeforeSave($this->event_before_save, $this->context, $table, $isNew, $data);

			if (in_array(false, $result, true)) {
				$this->setError($table->getError());
				return false;
			}

			// Store the data.
			if (!$table->store())
			{
				$this->setError($table->getError());
				return false;
			}



			if ((int)$table->id > 0) {

				if (!isset($data['product_ids'])) {
					$data['product_ids'] = '';
				}
				DiscountCart::storeDiscountProductsById($data['product_ids'], (int)$table->getId());

				if (!isset($data['cat_ids'])) {
					$data['cat_ids'] = [];
				}
				DiscountCart::storeDiscountCatsById($data['cat_ids'], (int)$table->getId());

				$this->saveI18nData($table->getId(), $i18nData);
			}

			// Clean the cache.
			$this->cleanCache();

			// Trigger the onContentAfterSave event.
			EventDispatcher::dispatchAfterSave($this->event_after_save, $this->context, $table, $isNew, $data);
		}
		catch (\Exception $e)
		{
			$this->setError($e->getMessage());

			return false;
		}

		$pkName = $table->getKeyName();

		if (isset($table->$pkName))
		{
			$this->setState($this->getName() . '.id', $table->$pkName);
		}
		$this->setState($this->getName() . '.new', $isNew);

		if ((int)$table->id > 0) {
			Group::storeGroupsById((int)$table->id, 5, $data['group']);
		}
		return true;
	}

	public function delete(&$pks = array())
	{
		ArrayHelper::toInteger($pks);
		$delete = parent::delete($pks);
		if ($delete) {
			$query = 'DELETE FROM #__phocacart_item_groups'
				. ' WHERE item_id IN ( ' . implode(',', $pks) . ' )'
				. ' AND type = 5';
			$this->_db->setQuery($query);
			$this->_db->execute();

			return $this->deleteI18nData($pks);
		}

		return false;
	}
}
