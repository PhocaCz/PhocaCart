<?php
/* @package Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */
namespace Phoca\Component\Phocacart\Administrator\Controller;

defined('_JEXEC') or die();

use Joomla\CMS\MVC\Controller\FormController;
use Phoca\Component\Phocacart\Administrator\MVC\Controller\AdminControllerTrait;

class CommonController extends FormController
{
	use AdminControllerTrait;

	protected $option = 'com_phocacart';

	public function execute($task)
	{
		$this->checkAdvancedPermission();
		return parent::execute($task);
	}
}

