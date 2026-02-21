<?php

namespace XQPF\Core\Modules;

use ReflectionClass;
use ReflectionMethod;

/**
 * CLI处理器模块
 * 
 * 处理命令行接口的请求，加载对应的CLI文件并执行指定方法
 * 支持方法注释解析和自动帮助生成
 */
class CLI
{
    /**
     * 处理CLI命令
     * 
     * @return void
     */
    public function handle(): void
    {
        global $argv;

        // 检查参数数量
        if (count($argv) < 3) {
            $this->showHelp();
            exit(1);
        }

        $cliFile = $argv[1];
        $cliMethod = $argv[2];
        $cliArgs = array_slice($argv, 3); // 获取额外参数

        $this->executeCommand($cliFile, $cliMethod, $cliArgs);
    }

    /**
     * 执行CLI命令
     * 
     * @param string $file CLI文件名
     * @param string $method 方法名
     * @param array $args 参数数组
     * @return void
     */
    private function executeCommand(string $file, string $method, array $args = []): void
    {
        $cliFilePath = FRAMEWORK_SYSTEM_DIR . '/CLI/' . $file . '.php';

        // 检查文件是否存在
        if (!file_exists($cliFilePath)) {
            echo "错误：CLI文件不存在 - " . $cliFilePath . PHP_EOL;
            exit(1);
        }

        // 引入文件
        require_once $cliFilePath;

        // 获取类名（假设类名与文件名相同）
        $className = 'XQPF\\CLI\\' . $file;

        // 检查类是否存在
        if (!class_exists($className)) {
            echo "错误：CLI类不存在 - " . $className . PHP_EOL;
            exit(1);
        }

        // 实例化类
        $cliInstance = new $className();

        // 检查方法是否存在
        if (!method_exists($cliInstance, $method)) {
            echo "错误：方法不存在 - " . $method . PHP_EOL;
            $this->showClassMethods($className);
            exit(1);
        }

        // 调用方法
        call_user_func_array([$cliInstance, $method], $args);
    }

    /**
     * 显示CLI帮助信息
     * 
     * @return void
     */
    private function showHelp(): void
    {
        echo "XQPF框架 CLI 工具" . PHP_EOL;
        echo "版本: " . FRAMEWORK_VERSION . PHP_EOL;
        echo "用法: php index.php <文件> <方法> [参数...]" . PHP_EOL . PHP_EOL;
        echo "示例:" . PHP_EOL;
        echo "  php index.php Main linkHelpers          # 调用Main.php中的linkHelpers方法" . PHP_EOL;
        echo "  php index.php Database cleanup          # 调用Database.php中的cleanup方法" . PHP_EOL;
        echo "  php index.php Main testWithArgs arg1 arg2 # 带参数调用方法" . PHP_EOL . PHP_EOL;
        echo "可用命令:" . PHP_EOL;
        $this->listAvailableCommands();
    }

    /**
     * 列出可用命令并解析注释
     * 
     * @return void
     */
    private function listAvailableCommands(): void
    {
        $cliDir = FRAMEWORK_SYSTEM_DIR . '/CLI/';
        if (!is_dir($cliDir)) {
            echo "  CLI目录不存在: " . $cliDir . PHP_EOL;
            return;
        }

        $files = scandir($cliDir);
        $commands = [];

        foreach ($files as $file) {
            if ($file === '.' || $file === '..' || pathinfo($file, PATHINFO_EXTENSION) !== 'php') {
                continue;
            }

            $className = 'XQPF\\CLI\\' . pathinfo($file, PATHINFO_FILENAME);
            $filePath = $cliDir . $file;

            // 检查文件是否可读
            if (!is_readable($filePath)) {
                continue;
            }

            // 引入文件以进行反射分析
            require_once $filePath;

            if (!class_exists($className)) {
                continue;
            }

            $reflectionClass = new ReflectionClass($className);
            $classComment = $this->parseComment($reflectionClass->getDocComment());

            $methods = $reflectionClass->getMethods(ReflectionMethod::IS_PUBLIC);
            $classMethods = [];

            foreach ($methods as $method) {
                if ($method->getName() === '__construct') {
                    continue;
                }

                $methodComment = $this->parseComment($method->getDocComment());
                $parameters = $method->getParameters();
                $paramDetails = [];

                foreach ($parameters as $param) {
                    $paramInfo = '';
                    if ($param->hasType()) {
                        $paramInfo .= $param->getType()->getName() . ' ';
                    }
                    $paramInfo .= '$' . $param->getName();
                    if ($param->isDefaultValueAvailable()) {
                        $paramInfo .= ' = ' . json_encode($param->getDefaultValue());
                    }
                    $paramDetails[] = $paramInfo;
                }

                $classMethods[] = [
                    'name' => $method->getName(),
                    'description' => $methodComment['description'] ?? '',
                    'params' => $paramDetails,
                    'comment' => $methodComment
                ];
            }

            if (!empty($classMethods)) {
                $commands[] = [
                    'file' => pathinfo($file, PATHINFO_FILENAME),
                    'class_comment' => $classComment,
                    'methods' => $classMethods
                ];
            }
        }

        // 输出命令列表
        foreach ($commands as $command) {
            echo PHP_EOL . "  " . $command['file'] . ":" . PHP_EOL;
            if (!empty($command['class_comment']['description'])) {
                echo "    " . $command['class_comment']['description'] . PHP_EOL;
            }

            foreach ($command['methods'] as $method) {
                echo "    - " . $method['name'];

                // 显示参数
                if (!empty($method['params'])) {
                    echo " [" . implode(' ', $method['params']) . "]";
                }

                echo PHP_EOL;

                // 显示方法描述
                if (!empty($method['description'])) {
                    echo "        " . $method['description'] . PHP_EOL;
                }

                // 显示参数详情
                if (!empty($method['comment']['params'])) {
                    foreach ($method['comment']['params'] as $paramName => $paramDesc) {
                        echo "          " . $paramName . " " . $paramDesc . PHP_EOL;
                    }
                }

                // 显示返回值和示例
                if (!empty($method['comment']['return'])) {
                    echo "          返回值: " . $method['comment']['return'] . PHP_EOL;
                }
            }
        }
    }

    /**
     * 解析注释文本
     * 
     * @param string|null $comment 注释文本
     * @return array 解析后的注释信息
     */
    private function parseComment(?string $comment): array
    {
        $result = [
            'description' => '',
            'params' => [],
            'return' => '',
            'examples' => []
        ];

        if (empty($comment)) {
            return $result;
        }

        $lines = explode("\n", $comment);
        $descriptionLines = [];

        foreach ($lines as $line) {
            $line = trim($line);

            // 移除注释符号
            $line = preg_replace('/^\s*\/\*\*\s*|\s*\*\/$|\s*\*\s?/', '', $line);

            if (empty($line)) {
                continue;
            }

            // 解析 @param 标签
            if (preg_match('/@param\s+(\S+)\s+\$(\S+)\s*(.*)/', $line, $matches)) {
                $result['params'][$matches[2]] = $matches[3] ?: $matches[1];
                continue;
            }

            // 解析 @return 标签
            if (preg_match('/@return\s+(\S+)\s*(.*)/', $line, $matches)) {
                $result['return'] = $matches[2] ?: $matches[1];
                continue;
            }

            // 解析 @example 标签
            if (preg_match('/@example\s+(.*)/', $line, $matches)) {
                $result['examples'][] = $matches[1];
                continue;
            }

            // 普通描述文本
            if (!preg_match('/^@/', $line)) {
                $descriptionLines[] = $line;
            }
        }

        $result['description'] = implode(' ', $descriptionLines);

        return $result;
    }

    /**
     * 显示类的所有公共方法及注释
     * 
     * @param string $className 类名
     * @return void
     */
    private function showClassMethods(string $className): void
    {
        if (!class_exists($className)) {
            return;
        }

        $reflectionClass = new ReflectionClass($className);
        $methods = $reflectionClass->getMethods(ReflectionMethod::IS_PUBLIC);
        $publicMethods = array_filter($methods, function ($method) {
            return $method->getName() !== '__construct';
        });

        if (!empty($publicMethods)) {
            echo "可用方法:" . PHP_EOL;
            foreach ($publicMethods as $method) {
                $methodComment = $this->parseComment($method->getDocComment());
                echo "  - " . $method->getName();

                // 显示参数
                $parameters = $method->getParameters();
                if (!empty($parameters)) {
                    $paramStrs = [];
                    foreach ($parameters as $param) {
                        $paramStr = '';
                        if ($param->hasType()) {
                            $paramStr .= $param->getType()->getName() . ' ';
                        }
                        $paramStr .= '$' . $param->getName();
                        if ($param->isDefaultValueAvailable()) {
                            $paramStr .= ' = ' . json_encode($param->getDefaultValue());
                        }
                        $paramStrs[] = $paramStr;
                    }
                    echo " [" . implode(' ', $paramStrs) . "]";
                }

                echo PHP_EOL;

                // 显示方法描述
                if (!empty($methodComment['description'])) {
                    echo "    " . $methodComment['description'] . PHP_EOL;
                }
            }
        }
    }
}
