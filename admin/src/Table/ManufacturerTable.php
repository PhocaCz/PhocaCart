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
class ManufacturerTable extends Table
{
    protected $_jsonEncode = array('metadata');

	function __construct(& $db) {
		parent::__construct('#__phocacart_manufacturers', 'id', $db);
	}

	function check() {
		if(empty($this->alias)) {
			$this->alias = $this->title;
		}
		$this->alias = Utils::getAliasName($this->alias);

		if (!isset($this->date) || $this->date == '0' || $this->date == '') {
			$this->date = '0000-00-00 00:00:00';
		}
		if (!isset($this->count_date) || $this->count_date == '0' || $this->count_date == '') {
			$this->count_date = '0000-00-00 00:00:00';
		}

		return true;
	}
}
?>
