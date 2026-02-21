<?php

namespace XQPF\Core\Modules;

use Throwable;

/**
 * 增强版错误处理类
 * 
 * 封装了错误和异常处理功能，包括日志记录和错误页面显示
 * 特别注意：Fatal error 只能通过 shutdown 函数捕获
 */
class ErrorHandler
{
    protected static $handledFatal = false;

    /**
     * 注册错误处理函数
     */
    public static function register(): void
    {
        // 设置异常处理程序
        set_exception_handler(function ($e) {
            self::handleException($e);
        });

        // 设置错误处理程序
        set_error_handler(function ($errno, $errstr, $errfile, $errline) {
            if (!(error_reporting() & $errno)) {
                return false;
            }
            $exception = new \ErrorException($errstr, 0, $errno, $errfile, $errline);
            self::handleException($exception);
            return true;
        });

        // 设置 shutdown 函数用于捕获致命错误
        register_shutdown_function(function () {
            $error = error_get_last();
            if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
                // 防止重复处理
                if (!self::$handledFatal) {
                    self::$handledFatal = true;
                    $exception = new \ErrorException(
                        $error['message'],
                        0,
                        $error['type'],
                        $error['file'],
                        $error['line']
                    );
                    self::handleException($exception, false, true);
                }
            }
        });
    }

    /**
     * 处理异常或错误消息
     *
     * @param Throwable|string $e 异常对象或错误消息字符串
     * @param boolean $saveLog 是否仅保存日志而不输出错误
     * @param boolean $isFatal 是否为致命错误
     */
    public static function handleException($e, bool $saveLog = false, bool $isFatal = false): void
    {
        // 确保输出缓冲区是干净的
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        // 记录错误日志
        self::logException($e);

        if ($saveLog) {
            return;
        }

        http_response_code(500);

        // 如果是字符串消息，转换为异常用于格式化输出
        if (is_string($e)) {
            $exception = new \RuntimeException($e);
        } else {
            $exception = $e;
        }

        // 如果是AJAX请求，返回JSON格式的错误信息
        if (self::isAjaxRequest()) {
            header('Content-Type: application/json');
            echo json_encode([
                'error' => true,
                'message' => $exception->getMessage(),
                'trace' => defined('FRAMEWORK_DEBUG') && FRAMEWORK_DEBUG ? $exception->getTrace() : null
            ]);
            exit;
        }

        // 输出错误信息到屏幕
        echo self::formatExceptionOutput($exception);

        // 终止执行
        exit;
    }

    /**
     * 检查是否为AJAX或Fetch/JSON请求（更宽松的检测）
     */
    private static function isAjaxRequest(): bool
    {
        $server = $_SERVER;

        // 常见的 X-Requested-With 判定（jQuery、Prototype 等）
        if (!empty($server['HTTP_X_REQUESTED_WITH']) && strtolower($server['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
            return true;
        }

        // 浏览器通过 Accept 头表示希望 JSON/JS
        if (!empty($server['HTTP_ACCEPT']) && (stripos($server['HTTP_ACCEPT'], 'application/json') !== false || stripos($server['HTTP_ACCEPT'], 'text/javascript') !== false)) {
            return true;
        }

        // 请求可能以 JSON 负载发送（fetch/fetch API）
        if (!empty($server['CONTENT_TYPE']) && stripos($server['CONTENT_TYPE'], 'application/json') !== false) {
            return true;
        }

        // Fetch API 可发送 Sec-Fetch-Mode，作为辅助判断
        if (!empty($server['HTTP_SEC_FETCH_MODE'])) {
            $mode = strtolower($server['HTTP_SEC_FETCH_MODE']);
            if (in_array($mode, ['cors', 'no-cors', 'same-origin'], true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * 记录异常或错误日志
     * 
     * @param Throwable|string $e 异常对象或错误消息字符串
     */
    public static function logException($e): void
    {
        $logDir = FRAMEWORK_LOG_DIR;
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0755, true);
        }

        $logFile = $logDir . '/error_' . date('Y-m-d') . '.log';

        if ($e instanceof Throwable) {
            // 处理异常对象
            $logContent = sprintf(
                "[%s] %s: %s in %s on line %d\nStack trace:\n%s\n",
                date('Y-m-d H:i:s'),
                get_class($e),
                $e->getMessage(),
                $e->getFile(),
                $e->getLine(),
                $e->getTraceAsString()
            );
        } else {
            // 处理字符串消息
            $logContent = sprintf(
                "[%s] LogMessage: %s\n",
                date('Y-m-d H:i:s'),
                $e
            );

            // 为字符串消息添加上下文信息，类似异常
            $debugBacktrace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 5);
            $callerInfo = '';
            if (!empty($debugBacktrace)) {
                // 找到调用 logException 的位置
                foreach ($debugBacktrace as $trace) {
                    if (isset($trace['file']) && $trace['file'] !== __FILE__) {
                        $callerInfo = sprintf(
                            "File: %s\nLine: %s\n",
                            $trace['file'] ?? 'unknown',
                            $trace['line'] ?? 'unknown'
                        );
                        break;
                    }
                }
            }

            if ($callerInfo) {
                $logContent .= "Caller info:\n" . $callerInfo;
            }
        }

        // 添加上下文信息
        if (defined('FRAMEWORK_DEBUG') && FRAMEWORK_DEBUG) {
            $logContent .= "Request URL: " . ($_SERVER['REQUEST_URI'] ?? 'N/A') . "\n";
            $logContent .= "Request Method: " . ($_SERVER['REQUEST_METHOD'] ?? 'N/A') . "\n";
            $logContent .= "Client IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'N/A') . "\n";
            $logContent .= "Request Parameters: " . var_export($_REQUEST, true) . "\n";
            if (!empty($_SESSION)) {
                $logContent .= "Session Data: " . var_export($_SESSION, true) . "\n";
            }
        }
        $logContent .= "PHP Version: " . phpversion() . "\n";
        $logContent .= "Memory Usage: " . memory_get_usage(true) . "\n";
        $logContent .= "Peak Memory Usage: " . memory_get_peak_usage(true) . "\n";
        $logContent .= "------------------------------------------------------------\n";

        @file_put_contents($logFile, $logContent, FILE_APPEND);
    }

    /**
     * 格式化异常输出
     */
    private static function formatExceptionOutput(Throwable $exception): string
    {
        $codeSnippet = self::getCodeSnippet($exception->getFile(), $exception->getLine());
        $isDebug = defined('FRAMEWORK_DEBUG') && FRAMEWORK_DEBUG;

        $output = '
        <style>
            .framework-error-container {
                background-color: #fff;
                box-shadow: 0px 0px 20px 20px rgba(0, 0, 0, 0.1);
                padding: 20px;
                margin: 20px;
                font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
                position: relative;
                border-left: 5px solid #b71c1c;
            }

            .framework-error-container .error-header {
                font-size: 24px;
                color: #b71c1c;
                margin-bottom: 20px;
                font-weight: bold;
            }

            .framework-error-container .error-section {
                margin-bottom: 20px;
                border-bottom: 1px solid #eee;
                padding-bottom: 15px;
            }

            .framework-error-container .error-section h3 {
                font-size: 18px;
                color: #333;
                margin-bottom: 10px;
                font-weight: 600;
            }

            .framework-error-container pre {
                background-color: #f5f5f5;
                padding: 10px;
                border-radius: 3px;
                overflow-x: auto;
            }

            .framework-error-container pre code {
                white-space: pre-wrap;
                word-break: break-word;
                font-family: Consolas, Monaco, "Andale Mono", monospace;
                font-size: 14px;
                line-height: 1.5;
                color: #333;
            }

            .framework-error-container .error-line {
                background-color: #ffebee;
                display: block;
                padding: 2px 4px;
                margin: 0 -4px;
                border-left: 3px solid #b71c1c;
            }

            .framework-error-container .error-footer {
                text-align: right;
                font-size: 12px;
                color: #777;
                margin-top: 20px;
            }

            .framework-error-container-close {
                position: absolute;
                font-size: 24px;
                color: #333;
                cursor: pointer;
                right: 20px;
                top: 20px;
                font-weight: bold;
            }

            .framework-error-container-close:hover {
                color: #b71c1c;
            }

            .error-type {
                display: inline-block;
                background-color: #b71c1c;
                color: white;
                padding: 2px 6px;
                border-radius: 3px;
                font-size: 14px;
                margin-left: 10px;
                vertical-align: middle;
            }
        </style>
        <div class="framework-error-container">
            <div class="error-header">
                系统错误 <span class="error-type">' . get_class($exception) . '</span>
            </div>
            <div class="error-section">
                <h3>错误信息:</h3>
                <pre><code class="language-php">' . htmlspecialchars($exception->getMessage(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</code></pre>
            </div>';

        if ($isDebug) {
            $output .= '
            <div class="error-section">
                <h3>位置:</h3>
                <pre><code class="language-php">' . htmlspecialchars($exception->getFile(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . ' 第 ' . $exception->getLine() . ' 行</code></pre>
            </div>
            <div class="error-section">
                <h3>错误堆栈:</h3>
                <pre><code class="language-php">' . htmlspecialchars($exception->getTraceAsString(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</code></pre>
            </div>
            <div class="error-section">
                <h3>错误代码片段:</h3>
                <pre><code class="language-php">' . $codeSnippet . '</code></pre>
            </div>
            <div class="error-section">
                <h3>异常详情:</h3>
                <pre><code class="language-php">' . htmlspecialchars(($exception), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</code></pre>
            </div>
            <div class="error-section">
                <h3>请求信息:</h3>
                <pre><code class="language-php">URL: ' . htmlspecialchars($_SERVER['REQUEST_URI'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '
Method: ' . htmlspecialchars($_SERVER['REQUEST_METHOD'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '
IP: ' . htmlspecialchars($_SERVER['REMOTE_ADDR'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</code></pre>
            </div>
            <div class="error-section">
                <h3>请求参数:</h3>
                <pre><code class="language-php">' . htmlspecialchars(var_export($_REQUEST) ?? "NULL", ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</code></pre>
            </div>';

            if (!empty($_SESSION)) {
                $output .= '<div class="error-section">
                    <h3>会话数据:</h3>
                    <pre><code class="language-php">' . htmlspecialchars(var_export($_SESSION) ?? "NULL", ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</code></pre>
                </div>';
            }

            $output .= '<div class="error-section">
                <h3>环境信息:</h3>
                <pre><code class="language-php">PHP 版本: ' . phpversion() . '
服务器: ' . htmlspecialchars(php_uname(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '
运行时间: ' . date('Y-m-d H:i:s') . '
内存使用: ' . memory_get_usage(true) . '
峰值内存: ' . memory_get_peak_usage(true) . '</code></pre>
            </div>';
        } else {
            $output .= '<div class="error-section">
                <h3>提示:</h3>
                <p>如需查看详细错误信息，请开启调试模式或联系系统管理员。</p>
            </div>';
        }

        $output .= '<div class="error-footer">
                <hr>
                <p>版本号 V:' . (defined('FRAMEWORK_VERSION') ? FRAMEWORK_VERSION : '1.0') . ' | ' . date('Y-m-d H:i:s') . '</p>
            </div>
        </div>';

        return $output;
    }

    /**
     * 获取文件中指定行的代码片段
     */
    private static function getCodeSnippet(string $file, int $line, int $padding = 5): string
    {
        if (!is_readable($file)) {
            return '无法读取文件: ' . htmlspecialchars($file);
        }

        try {
            $lines = file($file);
            if ($lines === false) {
                return '无法读取文件内容';
            }

            $start = max(0, $line - $padding - 1);
            $end = min(count($lines), $line + $padding);

            $snippet = '';
            for ($i = $start; $i < $end; $i++) {
                $lineNumber = $i + 1;
                $lineContent = htmlspecialchars($lines[$i], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                if ($lineNumber === $line) {
                    $snippet .= "<span class=\"error-line\">{$lineNumber}: {$lineContent}</span>";
                } else {
                    $snippet .= "{$lineNumber}: {$lineContent}";
                }
            }

            return $snippet;
        } catch (\Exception $e) {
            return '获取代码片段时出错: ' . htmlspecialchars($e->getMessage());
        }
    }
}
if (php_sapi_name() !== 'cli') {
    ErrorHandler::register();
}