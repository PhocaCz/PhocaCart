<?php
/**
 * @package     Joomla.Administrator
 * @subpackage  com_contact
 *
 * @copyright   Copyright (C) 2005 - 2018 Open Source Matters, Inc. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Phoca\Component\Phocacart\Administrator\Helper;

use Joomla\CMS\Factory;



defined('_JEXEC') or die;
use Phoca\Component\Phocacart\Administrator\Category\Category as PhocaCategory;
use Phoca\Component\Phocacart\Administrator\Manufacturer\Manufacturer;
use Joomla\CMS\Table\Table;
use Joomla\CMS\Language\Associations;
use Joomla\CMS\Factory;

use Joomla\CMS\Association\AssociationExtensionHelper;

Table::addIncludePath(__DIR__ . '/../tables');

/**
 * Content associations helper.
 *
 * @since  3.7.0
 */
class AssociationsHelper extends AssociationExtensionHelper
{
	/**
	 * The extension name
	 *
	 * @var     array   $extension
	 *
	 * @since   3.7.0
	 */
	protected $extension = 'com_phocacart';

	/**
	 * Array of item types
	 *
	 * @var     array   $itemTypes
	 *
	 * @since   3.7.0
	 */
	protected $itemTypes = array('phocacartitem', 'PhocaCategory', 'Manufacturer');

	/**
	 * Has the extension association support
	 *
	 * @var     boolean   $associationsSupport
	 *
	 * @since   3.7.0
	 */
	protected $associationsSupport = true;

	/**
	 * Get the associated items for an item
	 *
	 * @param   string  $typeName  The item type
	 * @param   int     $id        The id of item for which we need the associated items
	 *
	 * @return  array
	 *
	 * @since   3.7.0
	 */
	public function getAssociations($typeName, $id)
	{
		$type = $this->getType($typeName);



		$context    = 'com_phocacart.item';
		$catidField = '';


		if ($typeName === 'PhocaCategory') {
			$context    = 'com_phocacart.category';
		}

    if ($typeName === 'Manufacturer') {
      $context    = 'com_phocacart.manufacturer';
    }

		// Get the associations.
		$associations = Associations::getAssociations(
			$this->extension,
			$type['tables']['a'],
			$context,
			$id,
			'id',
			'alias',
			$catidField
		);

		return $associations;
	}

	/**
	 * Get item information
	 *
	 * @param   string  $typeName  The item type
	 * @param   int     $id        The id of item for which we need the associated items
	 *
	 * @return  JTable|null
	 *
	 * @since   3.7.0
	 */
	public function getItem($typeName, $id)
	{
		if (empty($id))
		{
			return null;
		}

		$table = null;

		$db = Factory::getContainer()->get('DatabaseDriver');
		switch ($typeName)
		{
			case 'phocacartitem':
				//$table = Table::getInstance('Item', 'Table');
				$table = Factory::getApplication()->bootComponent('com_phocacart')->getMVCFactory()->createTable('Item', 'Table', ['dbo' => $db]);
				break;

			case 'PhocaCategory':
				//$table = Table::getInstance('Category', 'Table');
				$table = Factory::getApplication()->bootComponent('com_phocacart')->getMVCFactory()->createTable('Category', 'Table', ['dbo' => $db]);
				break;

      case 'Manufacturer':
        //$table = Table::getInstance('Manufacturer', 'Table');
		$table = Factory::getApplication()->bootComponent('com_phocacart')->getMVCFactory()->createTable('Manufacturer', 'Table', ['dbo' => $db]);
        break;
		}

		if (empty($table))
		{
			return null;
		}

		$table->load($id);

		return $table;
	}

	/**
	 * Get information about the type
	 *
	 * @param   string  $typeName  The item type
	 *
	 * @return  array  Array of item types
	 *
	 * @since   3.7.0
	 */
	public function getType($typeName = '')
	{
		$fields  = $this->getFieldsTemplate();
		$tables  = [];
		$joins   = [];
		$support = $this->getSupportTemplate();
		$title   = '';

		if (in_array($typeName, $this->itemTypes))
		{
			switch ($typeName)
			{
				case 'phocacartitem':
					$fields['created_user_id'] = false;
					$fields['title'] = 'a.title';
					$fields['state'] = 'a.published';

					$support['state'] = true;
					$support['acl'] = true;
					$support['checkout'] = true;
					$support['category'] = true;
					$support['save2copy'] = true;

					$tables = array(
						'a' => '#__phocacart_products'
					);

					$title = 'product';
					break;

				case 'PhocaCategory':
					$fields['created_user_id'] = false;
					//$fields['created_user_id'] = 'a.created_user_id';
					//$fields['ordering'] = 'a.lft';
					//$fields['level'] = 'a.level';
					$fields['catid'] = '';
					$fields['state'] = 'a.published';

					$support['state'] = true;
					$support['acl'] = true;
					$support['checkout'] = true;
					$support['level'] = true;

					$tables = array(
						'a' => '#__phocacart_categories'
					);

					$title = 'category';
					break;

        case 'Manufacturer':
          $fields['created_user_id'] = false;
          $fields['catid'] = '';
          $fields['state'] = 'a.published';

          $support['state'] = true;
          $support['acl'] = false;
          $support['checkout'] = true;
          $support['level'] = false;

          $tables = array(
            'a' => '#__phocacart_manufacturers'
          );

          $title = 'manufacturer';
          break;
			}
		}

		return array(
			'fields'  => $fields,
			'support' => $support,
			'tables'  => $tables,
			'joins'   => $joins,
			'title'   => $title
		);
	}

  public function getAssociationsForItem($id = 0, $view = null) {
  }
}
