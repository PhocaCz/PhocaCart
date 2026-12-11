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
use Joomla\CMS\MVC\Model\AdminModel;
use Joomla\CMS\Table\Table;
use Phoca\Component\Phocacart\Administrator\MVC\Model\AdminModelTrait;
// jimport('joomla.application.component.modeladmin');
class StatisticModel extends AdminModel
{
    use AdminModelTrait;
	protected	$option 		= 'com_phocacart';
	protected 	$text_prefix	= 'com_phocacart';


	public function getTable($type = 'Statistic', $prefix = 'Table', $config = array()) {
		return Factory::getApplication()->bootComponent('com_phocacart')->getMVCFactory()->createTable($type, $prefix, $config);
	}

	public function getForm($data = array(), $loadData = true) {
		return false;
	}
}
?>
