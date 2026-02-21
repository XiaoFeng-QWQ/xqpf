<?php

namespace XQPF\Core;

use RuntimeException;
use XQPF\Core\Modules\WebSecurity;
use XQPF\Core\Modules\CLI;

/** 
 *       _  __   ____     ____     ______
 *      | |/ /  / __ \   / __ \   / ____/
 *      |   /  / / / /  / /_/ /  / /_    
 *     /   |  / /_/ /  / ____/  / __/    
 *    /_/|_|  \___\_\ /_/      /_/       
 * ------------------- 轻量级PHP快速启动框架
 * 注意事项：
 * - 文件路径必须遵守以下规则：
 *   - 路径末尾不得有斜杠 ("/")。
 *   - 路径必须以斜杠 ("/") 开头。
 *   - URI 也需符合以上规则。
 * -----------------------------------
 * 命名规范：
 * - `System` 目录下的所有文件使用大驼峰命名法。
 * - `App` 和 `StaticResources` 目录下的文件使用点号分隔的命名方式，目录使用大驼峰命名法。
 * - 项目根目录使用大驼峰命名法。
 * - 函数名使用小驼峰，函数内部变量也是
 * -----------------------------------
 * 
 * @copyright 2025 - 2026
 * @version 1.0.0.0
 * @author 小枫_QWQ <1432777209@qq.com>
 * @license Apache 2.0
 * @link https://xiaofengqwq.com
 */
class Main
{
    public Route $route;

    private const MIN_PHP_VERSION = '8.5';

    public function __construct()
    {
        if (version_compare(PHP_VERSION, self::MIN_PHP_VERSION, '<')) {
            throw new RuntimeException(
                "错误：XQPF框架需要PHP " . self::MIN_PHP_VERSION .
                    "或更高版本，当前PHP版本为" . PHP_VERSION
            );
        }
    }

    /**
     * 处理CLI模式
     */
    private function handleCLI(): void
    {
        // CLI模式下显示所有错误
        ini_set('display_errors', '1');
        error_reporting(E_ALL);

        $cliModule = new CLI();
        $cliModule->handle();
    }

    /**
     * 处理Web模式
     */
    private function handleWeb(): void
    {
        new WebSecurity()->checkRequest();
        $this->route = new Route();
        $this->route->processRoutes();
    }

    /**
     * 启动应用
     */
    public function run(): void
    {
        match (\php_sapi_name()) {
            'cli' => $this->handleCLI(),
            default => $this->handleWeb()
        };
    }
}
