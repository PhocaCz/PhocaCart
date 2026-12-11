<?php
/**
 * @package    phocacart
 * @subpackage Models
 * @copyright  Copyright (C) Jan Pavelka www.phoca.cz
 * @license    http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */

namespace Phoca\Component\Phocacart\Administrator\Model;

defined('_JEXEC') or die;

use Joomla\CMS\MVC\Model\AdminModel;
use Joomla\CMS\Table\Table;
use Phoca\Component\Phocacart\Administrator\MVC\Model\AdminModelTrait;
use Joomla\CMS\Factory;

class BookingslotModel extends AdminModel
{
    use AdminModelTrait;

    protected $option      = 'com_phocacart';
    protected $text_prefix = 'com_phocacart';

    public function getTable($type = 'BookingSlot', $prefix = 'Table', $config = array())
    {
        return Factory::getApplication()->bootComponent('com_phocacart')->getMVCFactory()->createTable($type, $prefix, $config);
    }

    public function getForm($data = array(), $loadData = true)
    {
        $form = $this->loadForm('com_phocacart.phocacartbookingslot', 'bookingslot', array('control' => 'jform', 'load_data' => $loadData));
        if (empty($form)) {
            return false;
        }
        return $form;
    }

    protected function loadFormData()
    {
        $data = Factory::getApplication()->getUserState('com_phocacart.edit.phocacartbookingslot.data', array());

        if (empty($data)) {
            $data = $this->getItem();
        }

        return $data;
    }
}
