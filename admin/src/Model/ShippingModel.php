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

use Phoca\Component\Phocacart\Administrator\Country\Country;
use Phoca\Component\Phocacart\Administrator\Group\Group;
use Phoca\Component\Phocacart\Administrator\Price\Price;
use Phoca\Component\Phocacart\Administrator\Region\Region;
use Phoca\Component\Phocacart\Administrator\Shipping\Shipping;
use Phoca\Component\Phocacart\Administrator\Utils\Utils;
use Phoca\Component\Phocacart\Administrator\Zone\Zone;
use Joomla\CMS\Form\FormFactoryInterface;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\CMS\MVC\Model\AdminModel;
use Joomla\CMS\Table\Table;
use Joomla\CMS\Factory;
use Joomla\CMS\Application\ApplicationHelper;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\Registry\Registry;
use Joomla\CMS\Language\Text;
use Phoca\Component\Phocacart\Administrator\Dispatcher\EventDispatcher;
use Phoca\Component\Phocacart\Administrator\I18n\I18nAdminModelTrait;
use Phoca\Component\Phocacart\Administrator\MVC\Model\AdminModelTrait;

class ShippingModel extends AdminModel
{
    use I18nAdminModelTrait, AdminModelTrait;

	protected	$option 		= 'com_phocacart';
	protected 	$text_prefix	= 'com_phocacart';
	protected $context = 'com_phocacart.shipping';

    public function __construct($config = [], ?MVCFactoryInterface $factory = null, ?FormFactoryInterface $formFactory = null)
    {
        parent::__construct($config, $factory, $formFactory);

        $this->i18nTable = '#__phocacart_shipping_methods_i18n';
        $this->i18nFields = [
            'title',
            'alias',
            'description',
            'description_info',
            'tracking_title',
            'tracking_description',
            'tracking_link',
        ];
    }

    public function getTable($type = 'Shipping', $prefix = 'Table', $config = array()) {
		return Factory::getApplication()->bootComponent('com_phocacart')->getMVCFactory()->createTable($type, $prefix, $config);
	}

	public function getForm($data = array(), $loadData = true) {
		$form = $this->loadForm('com_phocacart.phocacartshipping', 'Shipping', array('control' => 'jform', 'load_data' => $loadData));
        return $this->prepareI18nForm($form);
	}

	protected function loadFormData() {
		$data = Factory::getApplication()->getUserState('com_phocacart.edit.phocacartshipping.data', array());

		if (empty($data)) {
			$data = $this->getItem();
            $this->loadI18nItem($data);
			$price = new Price();
			$data->cost = $price->cleanPrice($data->cost);
			$data->cost_additional = $price->cleanPrice($data->cost_additional);
		}

		return $data;
	}

	protected function prepareTable($table) {
// jimport('joomla.filter.output');
		$table->title		= htmlspecialchars_decode($table->title, ENT_QUOTES);
		$table->alias		= ApplicationHelper::stringURLSafe((string)$table->alias);

		$table->cost 			= Utils::replaceCommaWithPoint($table->cost);
		$table->cost_additional	= Utils::replaceCommaWithPoint($table->cost_additional);
		$table->lowest_weight 	= Utils::replaceCommaWithPoint($table->lowest_weight);
		$table->highest_weight 	= Utils::replaceCommaWithPoint($table->highest_weight);
		$table->lowest_volume 	= Utils::replaceCommaWithPoint($table->lowest_volume);
		$table->highest_volume 	= Utils::replaceCommaWithPoint($table->highest_volume);
		$table->lowest_amount 	= Utils::replaceCommaWithPoint($table->lowest_amount);
		$table->highest_amount 	= Utils::replaceCommaWithPoint($table->highest_amount);
		$table->maximal_width 	= Utils::replaceCommaWithPoint($table->maximal_width);
		$table->maximal_height 	= Utils::replaceCommaWithPoint($table->maximal_height);
		$table->maximal_length 	= Utils::replaceCommaWithPoint($table->maximal_length);
        $table->minimal_width 	= Utils::replaceCommaWithPoint($table->minimal_width);
        $table->minimal_height 	= Utils::replaceCommaWithPoint($table->minimal_height);
        $table->minimal_length 	= Utils::replaceCommaWithPoint($table->minimal_length);
		$table->minimal_quantity= Utils::replaceCommaWithPoint($table->minimal_quantity);
		$table->maximal_quantity= Utils::replaceCommaWithPoint($table->maximal_quantity);


		if (empty($table->alias)) {
			$table->alias = ApplicationHelper::stringURLSafe((string)$table->title);
		}

		$table->tax_id 	= Utils::getIntFromString($table->tax_id);

		if (empty($table->id)) {
			// Set ordering to the last item if not set
			if (empty($table->ordering)) {
				$db = Factory::getContainer()->get('DatabaseDriver');
				$db->setQuery('SELECT MAX(ordering) FROM #__phocacart_shipping_methods');
				$max = $db->loadResult();

				$table->ordering = $max+1;
			}
		}
	}

	public function save($data)
	{
		$table = $this->getTable();

		if ((!empty($data['tags']) && $data['tags'][0] != '')) {
			$table->newTags = $data['tags'];
		}

		$key = $table->getKeyName();
		$pk = (!empty($data[$key])) ? $data[$key] : (int) $this->getState($this->getName() . '.id');
		$isNew = true;
        $i18nData = $this->prepareI18nData($data);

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

			// Plugin parameters are converted to params column in shipping table (x001)
			// Store form parameters of selected method
			$app			= Factory::getApplication();
			$dataPh			= $app->getInput()->get('phform', array(), 'array');
			if (!empty($dataPh['params'])) {
				$registry 	= new Registry($dataPh['params']);
				//$registry 	= new JRegistry($dataPh);
				$dataPhNew 	= $registry->toString();
				if($dataPhNew != '') {
					$data['params'] = $dataPhNew;
				}
			} else {
				$data['params'] = '';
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


			if (in_array(false, $result, true))
			{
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
				if (!isset($data['zone'])) { $data['zone'] = [];}
				Zone::storeZones($data['zone'], (int)$table->id);

				if (!isset($data['country'])) {$data['country'] = [];}
				Country::storeCountries($data['country'], (int)$table->id);

				if (!isset($data['region'])) {$data['region'] = [];}
				Region::storeRegions($data['region'], (int)$table->id);


				if (!isset($data['group'])) {$data['group'] = [];}
				Group::storeGroupsById((int)$table->id, 7, $data['group']);

                $this->saveI18nData($table->id, $i18nData);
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

		return true;
	}

	public function delete(&$pks = [])
    {
        if (parent::delete($pks)) {
            $query = 'DELETE FROM #__phocacart_item_groups'
                . ' WHERE item_id IN ( ' . implode(',', $pks) . ' )'
                . ' AND type = 7';
            $this->_db->setQuery($query);
            $this->_db->execute();

            return $this->deleteI18nData($pks);
        }

        return false;
    }


	public function setDefault($id = 0) {
		$user = Factory::getApplication()->getIdentity();
		$db   = Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class);

		if (!$user->authorise('core.edit.state', 'com_phocacart')) {
			throw new \Exception(Text::_('JLIB_APPLICATION_ERROR_EDITSTATE_NOT_PERMITTED'));
		}

		$table = $this->getTable();

		if (!$table->load((int) $id)){
			throw new \Exception(Text::_('COM_PHOCACART_ERROR_TABLE_NOT_FOUND'));
		}

		$db->setQuery("UPDATE #__phocacart_shipping_methods SET ".$db->quoteName('default')." = '0'");
		$db->execute();

		$db->setQuery("UPDATE #__phocacart_shipping_methods SET ".$db->quoteName('default')." = '1' WHERE id = " . (int) $id);
		$db->execute();

		$this->cleanCache();

		return true;
	}

	public function unsetDefault($id = 0) {

		$user = Factory::getApplication()->getIdentity();
		$db   = Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class);

		if (!$user->authorise('core.edit.state', 'com_phocacart')) {
			throw new \Exception(Text::_('JLIB_APPLICATION_ERROR_EDITSTATE_NOT_PERMITTED'));
		}

		$table = $this->getTable();

		if (!$table->load((int) $id)){
			throw new \Exception(Text::_('COM_PHOCACART_ERROR_TABLE_NOT_FOUND'));
		}

		// It is possible that nothing will be set as default
		$db->setQuery("UPDATE #__phocacart_shipping_methods SET ".$db->quoteName('default')." = '0' WHERE id = " . (int)$id);
		$db->execute();

		$this->cleanCache();

		return true;
	}
}
