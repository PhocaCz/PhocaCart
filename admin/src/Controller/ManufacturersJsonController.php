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

use Phoca\Component\Phocacart\Administrator\Manufacturer\Manufacturer;
use Phoca\Component\Phocacart\Administrator\MVC\Controller\Ajax\FeaturedControllerTrait;
use Phoca\Component\Phocacart\Administrator\MVC\Controller\Ajax\StateControllerTrait;
class ManufacturersJsonController extends CommonsController
{
    use StateControllerTrait, FeaturedControllerTrait;

    public function __construct($config = [], \Joomla\CMS\MVC\Factory\MVCFactoryInterface $factory = null, ?\Joomla\CMS\Application\CMSWebApplicationInterface $app = null, ?\Joomla\Input\Input $input = null)
    {
        $this->featuredController = 'phocacartmanufacturers';
        $this->featuredAuthorise = 'Manufacturer';

        parent::__construct($config, $factory, $app, $input);
    }

    public function &getModel($name = 'Manufacturer', $prefix = 'Administrator', $config = array())
    {
        $model = parent::getModel($name, $prefix, array('ignore_request' => true));
        return $model;
    }
}

