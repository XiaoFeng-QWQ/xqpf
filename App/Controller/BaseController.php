<?php

namespace App\Controller;

use Throwable;
use App\Config\AppConfig;
use RuntimeException;
use XQPF\Core\Modules\Cache;

/**
 * 基础控制器类
 *
 * 该类提供了基本的控制器功能，包括获取应用配置和处理异常。
 * 
 * @package XQPF\Core\Controller
 */
class BaseController extends AppConfig
{
    protected AppConfig $appConfig;

    public function __construct()
    {
        $this->appConfig = new AppConfig();
    }

    /**
     * 加载视图文件
     * 
     * @param string $viewName 视图文件路径（不含扩展名），如 '/pages/home'
     * @param array $data 传递给视图的关联数组数据
     * @param bool $returnContent 是否返回内容而不是直接输出
     * @return string|null 当$returnContent为true时返回渲染后的内容，否则返回null
     * @throws RuntimeException 当视图文件不存在时抛出异常
     */
    public function loadView(string $viewName, array $data = [], bool $returnContent = false): ?string
    {
        // 规范化视图路径，确保以斜杠开头
        $viewName = '/' . ltrim($viewName, '/');

        // 构建完整视图文件路径
        $viewFile = FRAMEWORK_APP_PATH . '/Views' . $viewName . '.php';

        if (!file_exists($viewFile)) {
            throw new RuntimeException("404视图文件不存在: {$viewFile}");
        }

        // 安全地提取变量到当前符号表
        extract($data, EXTR_SKIP | EXTR_REFS);

        // 使用输出缓冲捕获视图内容
        ob_start();

        // 包含视图文件
        include $viewFile;

        // 获取缓冲区内容
        $content = ob_get_contents();

        if ($returnContent) {
            // 返回内容前清理缓冲区
            ob_end_clean();
            return $content ?: '';
        } else {
            // 直接输出内容
            ob_end_flush();
            return null;
        }
    }

    /**
     * 获取当前完整URL的数组形式
     *
     * @return array 包含URL各部分的数组
     */
    public static function getCurrentUrlArray(): array
    {
        // 确定协议
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || $_SERVER['SERVER_PORT'] == 443 ? 'https://' : 'http://';

        // 获取主机名
        $host = $_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'];

        // 获取请求URI
        $requestUri = $_SERVER['REQUEST_URI'] ?? '/';

        // 解析查询字符串
        $queryString = $_SERVER['QUERY_STRING'] ?? '';
        parse_str($queryString, $queryParams);

        // 获取路径部分
        $path = parse_url($requestUri, PHP_URL_PATH);

        // 分割路径为数组，并过滤空值，同时重置索引从0开始
        $segments = array_values(array_filter(explode('/', $path), function ($segment) {
            return $segment !== '';
        }));

        // 构建URL数组
        $urlArray = [
            'full_url' => $protocol . $host . $requestUri,
            'protocol' => $protocol,
            'host' => $host,
            'path' => $path,
            'query' => $queryParams,
            'segments' => $segments, // 索引从0开始
        ];

        return $urlArray;
    }
}
