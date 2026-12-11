<?php
/**
 * @package    phocacart
 * @subpackage Controllers
 * @copyright  Copyright (C) Jan Pavelka www.phoca.cz
 * @license    http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */

namespace Phoca\Component\Phocacart\Administrator\Controller;

defined('_JEXEC') or die;
class BookingslotController extends CommonController
{
    protected $view_item = 'Bookingslot';
    protected $view_list = 'bookingslots';

    public function getModel($name = 'Bookingslot', $prefix = 'Administrator', $config = array('ignore_request' => true))
    {
        return parent::getModel($name, $prefix, $config);
    }
}
