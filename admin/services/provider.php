<?php
/* @package Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */

defined('_JEXEC') or die;

use Joomla\CMS\Component\Router\RouterFactoryInterface;
use Joomla\CMS\Dispatcher\ComponentDispatcherFactoryInterface;
use Joomla\CMS\Extension\ComponentInterface;
use Joomla\CMS\Extension\Service\Provider\ComponentDispatcherFactory;
use Joomla\CMS\Extension\Service\Provider\MVCFactory;
use Joomla\CMS\Extension\Service\Provider\RouterFactory;
use Joomla\CMS\HTML\Registry;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;
use Phoca\Component\Phocacart\Administrator\Extension\PhocacartComponent;

return new class implements ServiceProviderInterface
{
    public function register(Container $container)
    {
        // Third-party vendor libraries & API namespace
        \JLoader::registerNamespace('\\Mike42\\Escpos', __DIR__ . '/../src/Vendor/Escpos');
        \JLoader::register('Parsedown', __DIR__ . '/../src/Vendor/Parsedown/Parsedown.php');
        \JLoader::registerNamespace('Joomla\\Component\\Phocacart\\Api', JPATH_API . '/components/com_phocacart/src');

        $container->registerServiceProvider(new MVCFactory('\\Phoca\\Component\\Phocacart'));
        $container->registerServiceProvider(new ComponentDispatcherFactory('\\Phoca\\Component\\Phocacart'));
        $container->registerServiceProvider(new RouterFactory('\\Phoca\\Component\\Phocacart'));

        $container->set(
            ComponentInterface::class,
            function (Container $container) {
                $component = new Phocacartcomponent($container->get(ComponentDispatcherFactoryInterface::class));

                $component->setRegistry($container->get(Registry::class));
                $component->setMVCFactory($container->get(MVCFactoryInterface::class));
                $component->setRouterFactory($container->get(RouterFactoryInterface::class));

                return $component;
            }
        );
    }
};
