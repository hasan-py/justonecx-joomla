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
namespace JustOneCX\Plugin\System\JustOneCX\Policy;

defined('_JEXEC') or die;

final class PublicPage
{
    private const SENSITIVE = ['login','log-in','signin','sign-in','signup','sign-up','register','logout','signout','sign-out','account','admin','checkout','payment','billing','private','auth','oauth','password','reset','token','session','profile','dashboard','settings','member','workspace','user','cart','order','invite','2fa','mfa'];

    public static function validHost(string $host): bool
    {
        return strlen($host) <= 253
            && preg_match('/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z](?:[a-z0-9-]{0,61}[a-z0-9])$/D', $host) === 1;
    }

    public static function validPath(string $path): bool
    {
        if (strlen($path) > 300 || preg_match('~^/[a-z0-9/_-]*$~D', $path) !== 1 || str_contains($path, '//')) {
            return false;
        }
        foreach (explode('/', $path) as $segment) {
            foreach (self::SENSITIVE as $word) {
                if (str_contains($segment, $word)) return false;
            }
        }
        return true;
    }

    public static function configuration(string $key, string $host, string $lines, string $mode): ?array
    {
        if (!in_array($mode, ['manual', 'cmp'], true) || preg_match('/^pk_[A-Za-z0-9_-]{32}$/D', $key) !== 1
            || !self::validHost($host) || strlen($lines) > 3000) return null;

        $paths = preg_split('/\r\n|\n|\r/', $lines) ?: [];
        // A single trailing newline is harmless, blank intermediate rows are invalid.
        if (end($paths) === '') array_pop($paths);
        if (!$paths || count($paths) > 30) return null;
        foreach ($paths as $path) if (!self::validPath($path)) return null;
        return ['publicKey' => $key, 'host' => $host, 'paths' => array_values(array_unique($paths)), 'mode' => $mode];
    }

    public static function allows(array $config, string $scheme, string $host, ?int $port, string $requestTarget): bool
    {
        return $scheme === 'https' && $host === $config['host'] && ($port === null || $port === 443)
            && self::validPath($requestTarget) && in_array($requestTarget, $config['paths'], true);
    }
}
