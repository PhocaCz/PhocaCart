<?php
/* @package Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */
namespace Phoca\Component\Phocacart\Administrator\Table;



defined('_JEXEC') or die;
use Phoca\Component\Phocacart\Administrator\Utils\Utils;
use Joomla\CMS\Table\Table;
// jimport('joomla.filter.input');
class ShippingTable extends Table
{
	function __construct(& $db) {
		parent::__construct('#__phocacart_shipping_methods', 'id', $db);
	}

	function check() {
		if(empty($this->alias)) {
			$this->alias = $this->title;
		}
		$this->alias = Utils::getAliasName($this->alias);


        if (!isset($this->date) || $this->date == '0' || $this->date == '') {
			$this->date = '0000-00-00 00:00:00';
		}

		return true;
	}

	public function store($updateNulls = false){
		if ($this->default != '0') {
			$query = $this->_db->getQuery(true)
				->update('#__phocacart_shipping_methods')
				->set($this->_db->quoteName('default').' = \'0\'')
				->where($this->_db->quoteName('default').' = ' . $this->_db->quote($this->default));
			$this->_db->setQuery($query);
			$this->_db->execute();
		}
		return parent::store($updateNulls);
	}
}
?>
