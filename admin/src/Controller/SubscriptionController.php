<?php
/**
 * @package    phocacart
 * @subpackage Controllers
 * @copyright  Copyright (C) Jan Pavelka www.phoca.cz
 * @license    http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */

namespace Phoca\Component\Phocacart\Administrator\Controller;



defined('_JEXEC') or die;
use Phoca\Component\Phocacart\Administrator\Subscription\Subscription;
class SubscriptionController extends CommonController
{
    protected $view_item = 'Subscription';
    protected $view_list = 'subscriptions';

    public function getModel($name = 'Subscription', $prefix = 'Administrator', $config = array('ignore_request' => true))
    {
        return parent::getModel($name, $prefix, $config);
    }
}
