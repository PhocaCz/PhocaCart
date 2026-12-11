<?php
/**
 * @package    phocacart
 * @subpackage Controllers
 * @copyright  Copyright (C) Jan Pavelka www.phoca.cz
 * @license    http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */

namespace Phoca\Component\Phocacart\Administrator\Controller;



defined('_JEXEC') or die();
use Phoca\Component\Phocacart\Administrator\Subscription\Subscription;
class SubscriptionsController extends CommonsController
{
	public function &getModel($name = 'Subscription', $prefix = 'Administrator', $config = array()) {
		$model = parent::getModel($name, $prefix, array('ignore_request' => true));
		return $model;
	}
}
