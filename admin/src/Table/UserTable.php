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
class UserTable extends Table
{
	function __construct(& $db) {
		parent::__construct('#__phocacart_users', 'id', $db);
	}

  public function bind($src, $ignore = array())
  {
    if (isset($src['country'])) {
      $src['country'] = (int)$src['country'];
    }

    if (isset($src['region'])) {
      $src['region'] = (int)$src['region'];
    }

    return parent::bind($src, $ignore);
  }


  function check() {
		if(empty($this->alias)) {
			$this->alias = $this->title;
		}
		$this->alias = Utils::getAliasName($this->alias);

		return true;
	}
}
?>