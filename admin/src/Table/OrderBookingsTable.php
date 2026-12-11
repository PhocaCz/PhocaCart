<?php
/**
 * @package    phocacart
 * @subpackage Tables
 * @copyright  Copyright (C) Jan Pavelka www.phoca.cz
 * @license    http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */

namespace Phoca\Component\Phocacart\Administrator\Table;

defined('_JEXEC') or die;

use Joomla\CMS\Table\Table;

class OrderBookingsTable extends Table
{
    function __construct(&$db)
    {
        parent::__construct('#__phocacart_order_bookings', 'id', $db);
    }

    function check()
    {
        return true;
    }
}
