<?php
/**
 * @package    JustOneCX Joomla Connector
 * @copyright  Copyright (C) 2026 JustOneCX contributors.
 * @license    GNU General Public License version 2 or later; see LICENSE
 * SPDX-License-Identifier: GPL-2.0-or-later
 *
 * This program is free software: you can redistribute it and/or modify it
 * under the terms of the GNU General Public License as published by the
 * Free Software Foundation, either version 2, or (at your option) any later version.
 * This program is distributed WITHOUT ANY WARRANTY; without even the implied
 * warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 */
defined('_JEXEC') or die;

use Joomla\CMS\Extension\PluginInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;
use Joomla\Event\DispatcherInterface;
use JustOneCX\Plugin\System\JustOneCX\Extension\JustOneCX;

return new class implements ServiceProviderInterface {
    public function register(Container $container): void {
        $container->set(PluginInterface::class, static function (Container $container): PluginInterface {
            $plugin = new JustOneCX(
                $container->get(DispatcherInterface::class),
                (array) PluginHelper::getPlugin('system', 'justonecx')
            );
            $plugin->setApplication(Factory::getApplication());
            return $plugin;
        });
    }
};
