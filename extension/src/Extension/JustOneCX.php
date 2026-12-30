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
namespace JustOneCX\Plugin\System\JustOneCX\Extension;

defined('_JEXEC') or die;

use Joomla\CMS\Document\HtmlDocument;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Uri\Uri;
use Joomla\Event\SubscriberInterface;
use JustOneCX\Plugin\System\JustOneCX\Policy\PublicPage;

final class JustOneCX extends CMSPlugin implements SubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return ['onBeforeCompileHead' => 'onBeforeCompileHead'];
    }

    public function onBeforeCompileHead(): void
    {
        $app = $this->getApplication();
        if (!$app->isClient('site') || !$app->getIdentity()->guest || PluginHelper::isEnabled('system', 'cache')
            || (int) $app->get('caching', 0) !== 0) return;
        $document = $app->getDocument();
        if (!$document instanceof HtmlDocument) return;

        // Restrict to normal PUBLIC Joomla core article/category pages and home.
        $input = $app->getInput();
        if ($input->getCmd('option') !== 'com_content' ||
            !in_array($input->getCmd('view'), ['article','category','featured','categories'], true) ||
            $input->getCmd('task', '') !== '' || $input->getCmd('layout', '') === 'edit') return;
        $menu = $app->getMenu()->getActive();
        if (!$menu || (int) $menu->access !== 1) return;

        $config = PublicPage::configuration((string) $this->params->get('public_key',''),
            (string) $this->params->get('allowed_host',''), (string) $this->params->get('allowed_paths',''),
            (string) $this->params->get('mode','disabled'));
        if ($config === null) return;
        $uri = Uri::getInstance();
        $target = (string) ($_SERVER['REQUEST_URI'] ?? '');
        $port = $uri->getPort();
        if (!PublicPage::allows($config, $uri->getScheme(), $uri->getHost(), $port === null ? null : (int) $port, $target)) return;

        $document->addScriptOptions('plg_system_justonecx', $config, false);
        $base = 'plg_system_justonecx';
        $assets = $document->getWebAssetManager();
        $assets->registerAndUseStyle('plg.system.justonecx', $base . '/consent.css', ['version' => '1.0.1']);
        $assets->registerAndUseScript('plg.system.justonecx', $base . '/adapter.js',
            ['version' => '1.0.1'], ['defer' => true], ['core']);
    }
}
