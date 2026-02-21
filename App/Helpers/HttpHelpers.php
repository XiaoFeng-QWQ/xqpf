<?php

namespace App\Helpers;

class HttpHelpers
{
    /**
     * 验证 URL安全性
     */
    public static function validateUrl(string $url): array
    {
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            return ['valid' => false, 'message' => 'URL格式不正确'];
        }

        $parsedUrl = parse_url($url);
        $scheme = strtolower($parsedUrl['scheme'] ?? '');

        if (!in_array($scheme, ['http', 'https'])) {
            return ['valid' => false, 'message' => 'URL必须使用HTTP或HTTPS协议'];
        }

        $host = strtolower($parsedUrl['host'] ?? '');
        $localAddresses = ['localhost', '127.0.0.1', '0.0.0.0', '::1', '10.', '172.16.', '172.17.', '172.18.', '172.19.', '172.20.', '172.21.', '172.22.', '172.23.', '172.24.', '172.25.', '172.26.', '172.27.', '172.28.', '172.29.', '172.30.', '172.31.', '192.168.'];

        foreach ($localAddresses as $localAddr) {
            if (str_starts_with($host, $localAddr)) {
                return defined('FRAMEWORK_DEBUG') && FRAMEWORK_DEBUG === true
                    ? ['valid' => true, 'message' => '调试模式下允许本地地址']
                    : ['valid' => false, 'message' => 'URL不能指向本地地址或内部网络'];
            }
        }

        return ['valid' => true, 'message' => 'URL验证通过'];
    }

    /**
     * 检测是否为AJAX请求
     * @return bool
     */
    public static function isAjaxRequest(): bool
    {
        return isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';
    }
}
