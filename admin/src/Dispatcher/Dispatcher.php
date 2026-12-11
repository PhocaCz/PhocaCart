<?php
/* @package Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license   http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license   http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */

namespace Phoca\Component\Phocacart\Administrator\Dispatcher;

\defined('_JEXEC') or die;

use Joomla\CMS\Dispatcher\ComponentDispatcher;
use Joomla\CMS\MVC\Controller\BaseController;

/**
 * Component dispatcher resolving *JsonController when format=json is requested.
 */
class Dispatcher extends ComponentDispatcher
{
    /**
     * Resolve a controller, routing format=json requests to <Name>JsonController when available.
     *
     * @param   string  $name    Controller name
     * @param   string  $client  Optional client (Administrator, Site)
     * @param   array   $config  Optional controller config
     *
     * @return  BaseController
     */
    public function getController(string $name, string $client = '', array $config = []): BaseController
    {
        if ($this->input->getCmd('format', 'html') === 'json' && !str_ends_with(strtolower($name), 'json')) {
            $resolvedClient = $client ?: ucfirst($this->app->getName());

            if ($controller = $this->mvcFactory->createController($name . 'Json', $resolvedClient, $config, $this->app, $this->input)) {
                return $controller;
            }
        }

        return parent::getController($name, $client, $config);
    }
}
