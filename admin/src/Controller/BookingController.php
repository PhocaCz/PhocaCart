<?php
/**
 * @package    phocacart
 * @subpackage Controllers
 * @copyright  Copyright (C) Jan Pavelka www.phoca.cz
 * @license    http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */

namespace Phoca\Component\Phocacart\Administrator\Controller;



defined('_JEXEC') or die;
use Phoca\Component\Phocacart\Administrator\Booking\Booking;
class BookingController extends CommonController
{
    protected $view_item = 'Booking';
    protected $view_list = 'bookings';

    public function getModel($name = 'Booking', $prefix = 'Administrator', $config = array('ignore_request' => true))
    {
        return parent::getModel($name, $prefix, $config);
    }
}
