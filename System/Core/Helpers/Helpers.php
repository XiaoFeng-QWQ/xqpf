<?php

namespace XQPF\Core\Helpers;

use WhichBrowser\Parser;
use ValueError;
use Exception;

/**
 * 未分类辅助
 */
class Helpers
{
    /**
     * 生成JSON响应(内置exit)
     *
     * @param int $statusCode HTTP状态码
     * @param mixed $message 响应消息
     * @param mixed $data 返回数据（可以是数组或对象）
     * @return void 直接输出并退出
     */
    public static function jsonResponse(int $code, $message, $data = []): void
    {
        !headers_sent() && header('Content-Type: application/json;charset=utf-8');
        exit(compact('code', 'message', 'data')
            |> (fn($res) => array_merge(['APIVersion' => FRAMEWORK_VERSION], $res))
            |> (function ($data) {
                $clean = fn(string $str) => preg_replace('/[\x00-\x1F\x7F]/u', '', iconv('UTF-8', 'UTF-8//IGNORE', $str)); // 清理字符串，移除无效的UTF-8字符
                $process = function ($item) use ($clean, &$process) {
                    return match (true) {
                        is_array($item) || is_object($item) => array_map($process, $item),
                        is_resource($item) => '[Resource]',
                        $item instanceof \Closure => '[Closure]',
                        is_string($item) => $clean($item),
                        default => $item
                    };
                };
                return $process($data);
            })(...)
            |> (fn($s) => json_encode($s, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)));
    }

    /**
     * 输出调试信息到页面
     *
     * 仅在开发模式下（FRAMEWORK_DEBUG为true）显示调试栏。
     *
     * @return void
     */
    public function debugBar()
    {
        if ($_SERVER['REQUEST_URI'] === '/debug/sql') {
            return;
        }
        if (!defined('FRAMEWORK_DEBUG') || !FRAMEWORK_DEBUG) {
            return;
        }

        $executionTime = microtime(true) - ($_SERVER["REQUEST_TIME_FLOAT"] ?? microtime(true));
        $memoryUsage = memory_get_usage();
        $memoryPeakUsage = memory_get_peak_usage();
        $includedFiles = get_included_files();
        $backtrace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS);

        // 环境信息
        $phpVersion = PHP_VERSION;
        $serverSoftware = $_SERVER['SERVER_SOFTWARE'] ?? php_sapi_name();
        $user = get_current_user();
        $date = date('Y-m-d H:i:s');
        $requestUri = $_SERVER['REQUEST_URI'] ?? '';
        $method = $_SERVER['REQUEST_METHOD'] ?? '';
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        $frameworkVersion = defined('FRAMEWORK_VERSION') ? FRAMEWORK_VERSION : 'N/A';

        // 输出样式和结构
        echo <<<HTML
<style>
#debug-bar{position:fixed;left:0;width:100%;background:#1a1a1a;color:#e0e0e0;padding:5px 10px;z-index:9999;display:flex;justify-content:space-between;align-items:center;font-family:'Segoe UI',Roboto,'Helvetica Neue',Arial,sans-serif;font-size:13px;box-shadow:0 -2px 10px rgba(0,0,0,0.3);border-top:1px solid #333;transition:all 0.3s ease}
#debug-bar.bottom{bottom:0}
#debug-bar.top{top:0;border-top:none;border-bottom:1px solid #333}
.debug-info{display:flex;gap:15px;overflow-x:auto;padding:3px 0;scrollbar-width:thin}
.debug-info::-webkit-scrollbar{height:3px}.debug-info::-webkit-scrollbar-thumb{background:#555}
.debug-info span{white-space:nowrap;display:flex;align-items:center;gap:4px}
.debug-info strong{color:#a0a0a0;font-weight:500}
.debug-actions{display:flex;gap:8px;margin-left:10px}
.debug-actions button{background:#333;color:#e0e0e0;border:none;padding:4px 10px;margin-right:20px;border-radius:3px;cursor:pointer;font-size:12px;transition:all 0.2s;display:flex;align-items:center;gap:4px}
.debug-actions button:hover{background:#444}
.debug-actions button i{font-size:12px}
#debug-tabs{display:none;position:absolute;left:0;width:100%;background:#252525;color:#e0e0e0;max-height:60vh;overflow-y:scroll;box-shadow:0 -2px 10px rgba(0,0,0,0.3)}
#debug-bar.bottom #debug-tabs{bottom:100%}
#debug-bar.top #debug-tabs{top:100%}
.tab-header{display:flex;background:#1e1e1e;border-bottom:1px solid #333;overflow-x:auto;position:sticky;top:0;z-index:10}
.tab-header::-webkit-scrollbar{height:3px}.tab-header::-webkit-scrollbar-thumb{background:#555}
.tab-header button{background:transparent;border:none;color:#a0a0a0;padding:8px 15px;cursor:pointer;white-space:nowrap;font-size:12px;transition:all 0.2s;border-right:1px solid #333;display:flex;align-items:center;gap:5px}
.tab-header button:last-child{border-right:none}
.tab-header button:hover{color:#e0e0e0;background:#333}
.tab-header button.active{color:#fff;background:#333;font-weight:500}
.tab-content{overflow-y:auto;max-height:calc(60vh - 40px)}
.tab-panel{display:none;padding:10px}
.tab-panel.active{display:block}
.backtrace-item{margin-bottom:10px;padding-bottom:10px;border-bottom:1px solid #333}
.backtrace-item:last-child{border-bottom:none}
.query-info{margin-bottom:15px;padding-bottom:15px;border-bottom:1px solid #333}
.query-info:last-child{border-bottom:none}
.query-sql{color:#4CAF50;margin:5px 0}
.query-time{color:#FF9800;font-size:12px}
.query-params{color:#2196F3;margin:5px 0;font-size:12px}
.query-caller{color:#9C27B0;font-size:11px;margin-top:5px;opacity:0.8}
pre{margin:0;white-space:pre-wrap;word-break:break-word;font-family:'Consolas','Monaco','Courier New',monospace;font-size:12px;line-height:1.4}
.env-table{width:100%;border-collapse:collapse;margin-bottom:10px}
.env-table td,.env-table th{border:1px solid #333;padding:4px 8px;font-size:12px;color:#a0a0a0;}
.env-table th{background:#222;color:#a0a0a0;text-align:left}
.superglobal-table{width:100%;border-collapse:collapse;margin-bottom:10px}
.superglobal-table td,.superglobal-table th{border:1px solid #333;padding:4px 8px;font-size:12px;color:#a0a0a0;}
.superglobal-table th{background:#222;color:#a0a0a0;text-align:left}
@media (max-width:768px){.debug-info{gap:8px}.debug-info span{flex-direction:column;align-items:flex-start;gap:0}.debug-actions{gap:5px}}
</style>
<div id="debug-bar" class="bottom">
    <div class="debug-info">
        <span><strong>Time:</strong> {$this->formatNumber($executionTime, 4)}s</span>
        <span><strong>Memory:</strong> {$this->formatNumber($memoryUsage / 1024, 2)}KB</span>
        <span><strong>Peak:</strong> {$this->formatNumber($memoryPeakUsage / 1024, 2)}KB</span>
        <span><strong>PHP:</strong> {$phpVersion}</span>
        <span><strong>XQPF Framework Version:</strong> {$frameworkVersion}</span>
        <span><strong>Req:</strong> {$method} {$requestUri}</span>
        <span><strong>IP:</strong> {$ip}</span>
HTML;
        echo <<<HTML
    </div>
    <div class="debug-actions">
        <button onclick="togglePosition()" title="切换位置">⇅</button>
        <button onclick="toggleTabs()" title="显示/隐藏调试详情">🐞 Debug</button>
        <button onclick="copyDebugInfo()" title="复制调试信息">📋 Copy</button>
    </div>
    <div id="debug-tabs">
        <div class="tab-header">
            <button class="active" onclick="switchTab(event, 'env-info')">环境</button>
            <button onclick="switchTab(event, 'backtrace')">调用栈</button>
            <button onclick="switchTab(event, 'included-files')">文件</button>
            <button onclick="switchTab(event, 'db-queries')">SQL</button>
            <button onclick="switchTab(event, 'superglobals')">全局变量</button>
        </div>
        <div id="env-info" class="tab-panel active">
            <table class="env-table">
                <tr><th>时间</th><td>{$date}</td></tr>
                <tr><th>PHP</th><td>{$phpVersion}</td></tr>
                <tr><th>框架</th><td>{$frameworkVersion}</td></tr>
                <tr><th>服务器</th><td>{$serverSoftware}</td></tr>
                <tr><th>用户</th><td>{$user}</td></tr>
                <tr><th>请求</th><td>{$method} {$requestUri}</td></tr>
                <tr><th>IP</th><td>{$ip}</td></tr>
                <tr><th>执行时间</th><td>{$this->formatNumber($executionTime, 4)}s</td></tr>
                <tr><th>内存</th><td>{$this->formatNumber($memoryUsage / 1024, 2)}KB (峰值: {$this->formatNumber($memoryPeakUsage / 1024, 2)}KB)</td></tr>
            </table>
        </div>
        <div id="backtrace" class="tab-panel">
            <pre>
HTML;
        foreach ($backtrace as $i => $trace) {
            echo "<div class='backtrace-item'>";
            echo "#{$i} ";
            echo "File: " . ($trace['file'] ?? '') . "\n";
            echo "Line: " . ($trace['line'] ?? '') . "\n";
            echo "Function: " . ($trace['function'] ?? '') . "\n";
            echo "Class: " . ($trace['class'] ?? '') . "\n";
            echo "Type: " . ($trace['type'] ?? '') . "\n";
            if (!empty($trace['args'])) {
                echo "Args: " . htmlspecialchars(print_r($trace['args'], true)) . "\n";
            }
            echo "</div>";
        }
        echo <<<HTML
            </pre>
        </div>
        <div id="included-files" class="tab-panel">
            <pre>
HTML;
        echo "Conut: " . count($includedFiles) . "\n";
        echo "Files:\n";
        foreach ($includedFiles as $file) {
            echo htmlspecialchars($file) . "\n";
        }
        echo <<<HTML
            </pre>
        </div>
        <div id="db-queries" class="tab-panel">
            <iframe src="/debug/sql" width="100%" height="5000px" frameborder="0" style="coler: #ffff"></iframe>
        </div>
        <div id="superglobals" class="tab-panel">
            <table class="superglobal-table">
HTML;
        foreach (['_GET', '_POST', '_COOKIE', '_SESSION', '_FILES', '_SERVER'] as $sg) {
            $arr = $GLOBALS[$sg] ?? [];
            echo "<tr><th>\${$sg}</th><td><pre>" . htmlspecialchars(print_r($arr, true)) . "</pre></td></tr>";
        }
        echo <<<HTML
            </table>
        </div>
    </div>
</div>
<script>
function togglePosition() {
    const debugBar = document.getElementById('debug-bar');
    debugBar.classList.toggle('bottom');
    debugBar.classList.toggle('top');
}
function toggleTabs() {
    const debugTabs = document.getElementById('debug-tabs');
    debugTabs.style.display = (debugTabs.style.display === 'none' || !debugTabs.style.display) ? 'block' : 'none';
}
function switchTab(event, tabId) {
    document.querySelectorAll('#debug-tabs .tab-header button').forEach(btn => btn.classList.remove('active'));
    event.currentTarget.classList.add('active');
    document.querySelectorAll('#debug-tabs .tab-panel').forEach(panel => panel.classList.remove('active'));
    document.getElementById(tabId).classList.add('active');
}
function copyDebugInfo() {
    let text = '';
    text += '[环境信息]\\n';
    document.querySelectorAll('#env-info .env-table tr').forEach(tr => {
        text += tr.children[0].innerText + ': ' + tr.children[1].innerText + '\\n';
    });
    text += '\\n[调用栈]\\n';
    text += document.querySelector('#backtrace pre').innerText + '\\n';
    text += '\\n[SQL]\\n';
    if(document.querySelector('#db-queries')) {
        text += document.querySelector('#db-queries').innerText + '\\n';
    }
    text += '\\n[全局变量]\\n';
    document.querySelectorAll('#superglobals .superglobal-table tr').forEach(tr => {
        text += tr.children[0].innerText + ':\\n' + tr.children[1].innerText + '\\n';
    });
    navigator.clipboard.writeText(text).then(function() {
        alert('调试信息已复制到剪贴板');
    }, function() {
        alert('复制失败');
    });
}
</script>
HTML;
    }

    /**
     * 数字格式化
     * ---------
     */
    public function formatNumber($number, $decimals = 2)
    {
        return number_format((float)$number, $decimals, '.', '');
    }


    /**
     * HTTP重定向（内置exit）
     * 
     * 安全地执行HTTP重定向，支持自定义状态码，自动处理URL安全编码，
     * 确保重定向后脚本立即终止，防止后续代码意外执行。
     * 
     * @param string $url 重定向目标URL
     * @param int $code HTTP重定向状态码，默认为302临时重定向
     * @param bool $secure 是否启用安全过滤，默认为true
     * @return void 直接执行重定向并终止脚本
     * @see https://developer.mozilla.org/en-US/docs/Web/HTTP/Redirections
     */
    public static function redirect(string $url, int $code = 302, bool $secure = true): void
    {
        $url = $secure ? htmlspecialchars($url, ENT_QUOTES) : $url;

        !headers_sent() && header("Location: $url", true, $code);
        exit;
    }

    /**
     * 渲染带有占位符的模板字符串
     * -----------------------
     * 
     * 将模板中的 {placeholder} 替换为上下文中对应的值
     * 
     * @param string $template 包含占位符的模板字符串，占位符格式为 {key}
     * @param array $context 关联数组，包含要替换的键值对
     * 
     * @return string 替换后的字符串
     * 
     * @throws ValueError 当模板中包含的占位符在上下文中不存在时抛出
     * 
     * @example
     * $result = renderTemplate(
     *     "Hello, {name}! Your ID is {id}",
     *     ['name' => 'John', 'id' => 123]
     * );
     * // 返回: "Hello, John! Your ID is 123"
     * 
     * @example
     * // 会抛出 ValueError 异常:
     * renderTemplate("Hello, {name}!", []);
     */
    public static function renderTemplate(string $template, array $context, bool $strict = true): string
    {
        return preg_replace_callback(
            '/\{(\w+)(?:\|([^}]+?))?\}/',
            function ($match) use ($context, $strict) {
                $key = $match[1];
                $default = $match[2] ?? null;

                if (array_key_exists($key, $context)) {
                    return $context[$key];
                }

                if ($default !== null) {
                    return $default;
                }

                if ($strict) {
                    throw new ValueError("Missing template variable: {$key}");
                }

                // 非严格模式，保留原占位符
                return $match[0];
            },
            $template
        );
    }

    /**
     * 获取访问者IP
     * -----------
     * 
     * @return string
     */
    public static function getIp(): string
    {
        if (!empty($_SERVER['HTTP_CLIENT_IP']) && filter_var($_SERVER['HTTP_CLIENT_IP'], FILTER_VALIDATE_IP)) {
            return $_SERVER['HTTP_CLIENT_IP'];
        }

        if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            foreach (explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']) as $ip) {
                $ip = trim($ip);
                if (filter_var($ip, FILTER_VALIDATE_IP)) {
                    return $ip;
                }
            }
        }

        if (!empty($_SERVER['REMOTE_ADDR']) && filter_var($_SERVER['REMOTE_ADDR'], FILTER_VALIDATE_IP)) {
            return $_SERVER['REMOTE_ADDR'];
        }

        return 'unknown';
    }

    /**
     * 生成随机字符串（支持预设模式和自定义字符集）
     * -------------
     *
     * @param int $length 长度，非负（当使用预设模式时此参数可能被忽略）
     * @param string|array|null $charset 可选参数，可以是：
     *     - null: 使用默认字符集
     *     - string: 自定义字符集（支持多字节字符）
     *     - array: 预设模式，支持 'uuid', 'hex', 'alphanum', 'lowercase', 'uppercase', 'numeric', 'symbols'
     * @return string
     * @throws ValueError 当参数无效时抛出
     */
    public static function generateRandomString(int $length = 32, string|array|null $charset = null): string
    {
        // 定义预设字符集
        $presets = [
            'hex' => [
                'charset' => '0123456789abcdef',
                'length' => null, // 使用传入的length参数
                'format' => null
            ],
            'alphanum' => [
                'charset' => '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ',
                'length' => null,
                'format' => null
            ],
            'lowercase' => [
                'charset' => 'abcdefghijklmnopqrstuvwxyz',
                'length' => null,
                'format' => null
            ],
            'uppercase' => [
                'charset' => 'ABCDEFGHIJKLMNOPQRSTUVWXYZ',
                'length' => null,
                'format' => null
            ],
            'numeric' => [
                'charset' => '0123456789',
                'length' => null,
                'format' => null
            ],
            'symbols' => [
                'charset' => '!@#$%^&*()-_=+[]{}|;:,.<>?',
                'length' => null,
                'format' => null
            ]
        ];

        // 处理预设模式
        $actualLength = $length;
        $actualCharset = $charset;
        $format = null;

        if (is_array($charset)) {
            if (empty($charset) || !isset($charset[0])) {
                throw new ValueError('Preset mode cannot be empty');
            }

            $mode = $charset[0];
            if (!isset($presets[$mode])) {
                throw new ValueError(sprintf('Unknown preset mode: %s', $mode));
            }

            $preset = $presets[$mode];
            $actualCharset = $preset['charset'];

            if ($preset['length'] !== null) {
                $actualLength = $preset['length'];
            }

            $format = $preset['format'];
        }

        // 验证长度
        if ($actualLength < 0) {
            throw new ValueError('Length must be non-negative');
        }

        // 设置默认字符集（如果未指定）
        $default = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $chars = $actualCharset ?? $default;

        // 将字符集拆分为字符数组，支持多字节字符
        $pool = preg_split('//u', $chars, -1, PREG_SPLIT_NO_EMPTY);
        if (!$pool || count($pool) === 0) {
            throw new ValueError('Character set cannot be empty');
        }

        $maxIndex = count($pool) - 1;
        $randomString = '';

        // 使用 cryptographically secure 的 random_int
        for ($i = 0; $i < $actualLength; $i++) {
            $randomString .= $pool[random_int(0, $maxIndex)];
        }

        // 应用格式（主要用于UUID）
        if ($format !== null) {
            $randomString = self::applyFormat($randomString, $format);
        }

        return $randomString;
    }

    /**
     * 应用格式到随机字符串
     * @param string $randomString 随机字符串
     * @param string $format 格式字符串
     * @return string 格式化后的字符串
     */
    private static function applyFormat(string $randomString, string $format): string
    {
        $result = '';
        $index = 0;

        for ($i = 0; $i < strlen($format); $i++) {
            $char = $format[$i];

            if ($char === 'x') {
                $result .= $randomString[$index++] ?? '';
            } elseif ($char === 'y') {
                // 对于UUID中的'y'位置，生成特定的变体标识符
                $result .= dechex(random_int(8, 11));
            } elseif ($char === '4') {
                $result .= '4';
            } else {
                $result .= $char;
            }
        }

        return $result;
    }

    /**
     * 生成十六进制随机字符串
     * @param int $length 长度
     * @return string
     */
    public static function randomHex(int $length = 32): string
    {
        return self::generateRandomString($length, ['hex']);
    }
}
