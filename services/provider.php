<?php
/** @license GPL-3.0-or-later; SPDX-License-Identifier: GPL-3.0-or-later */
defined('_JEXEC') or die;

use BlackBrix\Plugin\System\OpenGraph\Extension\OpenGraph;
use Joomla\CMS\Extension\PluginInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;
use Joomla\Event\DispatcherInterface;

return new class implements ServiceProviderInterface {
    public function register(Container $container): void
    {
        $container->set(PluginInterface::class, static function (Container $container): PluginInterface {
            $plugin = new OpenGraph(
                $container->get(DispatcherInterface::class),
                (array) PluginHelper::getPlugin('system', 'opengraph')
            );
            $plugin->setApplication(Factory::getApplication());
            return $plugin;
        });
    }
};
