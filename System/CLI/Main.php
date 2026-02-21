<?php

namespace XQPF\CLI;

use App\Models\OAuth2Model;

/**
 * CLI主工具类
 * 
 * 提供系统管理、缓存清理、信息查看等常用功能
 * 这是框架的主要命令行工具入口
 */
class Main
{
    /**
     * 显示系统信息
     * 
     * 输出框架版本、PHP版本、系统路径等详细信息
     * 用于系统状态检查和故障排查
     * 
     * @return void
     */
    public function systemInfo(): void
    {
        echo "XQPF框架系统信息:" . PHP_EOL;
        echo "版本: " . FRAMEWORK_VERSION . PHP_EOL;
        echo "PHP版本: " . PHP_VERSION . PHP_EOL;
        echo "根目录: " . FRAMEWORK_DIR . PHP_EOL;
        echo "系统目录: " . FRAMEWORK_SYSTEM_DIR . PHP_EOL;
    }

    /**
     * 测试带参数的方法
     * 
     * 用于演示CLI参数传递功能
     * 可以接收多个参数并显示参数信息
     * 
     * @param string $arg1 第一个参数，必需参数
     * @param string $arg2 第二个参数，可选参数，默认值为'default'
     * @return void
     * @example php index.php Main testWithArgs value1 value2
     */
    public function testWithArgs(string $arg1, string $arg2 = 'default'): void
    {
        echo "测试带参数的方法:" . PHP_EOL;
        echo "参数1: " . $arg1 . PHP_EOL;
        echo "参数2: " . $arg2 . PHP_EOL;
    }

    /**
     * 显示服务器环境信息
     * 
     * 输出服务器软件、操作系统、内存使用情况等信息
     * 用于环境检查和性能分析
     * 
     * @return void
     */
    public function serverInfo(): void
    {
        echo "服务器环境信息:" . PHP_EOL;
        echo "服务器软件: " . ($_SERVER['SERVER_SOFTWARE'] ?? 'CLI') . PHP_EOL;
        echo "操作系统: " . PHP_OS . PHP_EOL;
        echo "内存限制: " . ini_get('memory_limit') . PHP_EOL;
        echo "最大执行时间: " . ini_get('max_execution_time') . "秒" . PHP_EOL;
    }

    /**
     * 删除过期的资源
     *
     * @return void
     */
    public function cleanupExpired(): void {}
}
