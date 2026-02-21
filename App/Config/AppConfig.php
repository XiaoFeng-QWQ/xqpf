<?php

namespace App\Config;

/**
 * 应用配置类
 */
class AppConfig
{
    /**
     * 获取缓存配置
     */
    public static function getCacheConfig(): array
    {
        return [
            'enabled' => true,
            'driver' => 'file',
            'ttl' => 300,
            'path' => FRAMEWORK_DIR . '/Writable/cache',
            'prefix' => 'cache_'
        ];
    }

    /**
     * 获取站点信息
     */
    public static function getSiteInfo(): array
    {
        return [
            'name' => 'XQPF',
            'url' => 'https://xiaofengqwq.com',
        ];
    }

    /**
     * API规则配置
     */
    public static function getApi(): array
    {
        return [
            'enableCrossDomain' => true,
            'allowCrossDomainlist' => '*'
        ];
    }
}
