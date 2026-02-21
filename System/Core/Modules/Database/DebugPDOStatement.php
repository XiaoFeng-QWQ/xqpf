<?php

namespace XQPF\Core\Modules\Database;

use PDO;
use PDOStatement;

/**
 * 调试用的PDOStatement类
 */
class DebugPDOStatement extends PDOStatement
{
    private PDO $connection;
    private float $startTime;
    private array $boundParams = [];

    /**
     * 查询日志文件路径
     */
    private $queryLogFile;

    protected function __construct(PDO $connection)
    {
        $this->connection = $connection;
        $this->queryLogFile = FRAMEWORK_DIR . '/Writable/logs/db_' . date('Y-m-d', time()) . '.log';
    }

    /**
     * 记录查询日志到文件
     *
     * @param string $sql SQL语句
     * @param array $params 参数
     * @param float $time 执行时间(秒)
     * @param array $callStack 完整调用堆栈
     */
    private function logQuery(string $sql, array $params = [], float $time = 0, array $callStack = []): void
    {
        if (!defined('FRAMEWORK_DEBUG') || !FRAMEWORK_DEBUG) {
            return;
        }

        // 确保日志目录存在
        $logDir = dirname($this->queryLogFile);
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }

        // 简化调用堆栈信息，使其更易读
        $simplifiedStack = $this->simplifyCallStack($callStack);

        // 获取主要调用者（第一个非 PDO 类）
        $mainCaller = $this->getMainCaller($callStack);

        // 创建日志数据数组
        $logData = [
            'timestamp' => date('Y-m-d H:i:s'),
            'caller' => $mainCaller, // 保持原有格式的兼容性
            'stack' => $simplifiedStack, // 完整堆栈
            'sql' => $sql,
            'params' => $params,
            'time' => $time
        ];

        // 序列化数据并写入日志文件
        $serializedData = serialize($logData) . PHP_EOL;
        file_put_contents($this->queryLogFile, $serializedData, FILE_APPEND);
    }

    public function execute($params = null): bool
    {
        $this->startTime = microtime(true);

        // 合并绑定的参数和execute参数
        $mergedParams = $this->boundParams;
        if (is_array($params)) {
            $mergedParams = array_merge($mergedParams, $params);
        }

        $result = parent::execute($params);
        $time = microtime(true) - $this->startTime;

        // 获取完整调用堆栈
        $backtrace = debug_backtrace(DEBUG_BACKTRACE_PROVIDE_OBJECT, 15);

        // 清理调用堆栈，移除非必要信息
        $callStack = $this->cleanCallStack($backtrace);

        // 记录查询日志
        $this->logQuery($this->queryString, $mergedParams, $time, $callStack);

        // 清空绑定参数
        $this->boundParams = [];

        return $result;
    }

    /**
     * 清理调用堆栈，移除非必要信息
     */
    private function cleanCallStack(array $backtrace): array
    {
        $cleanedStack = [];

        // 跳过PDO内部调用
        $skipClasses = ['PDO', 'PDOStatement', 'DebugPDO', 'DebugPDOStatement', __CLASS__];
        $skipFunctions = ['call_user_func_array', 'call_user_func'];

        foreach ($backtrace as $index => $trace) {
            $class = $trace['class'] ?? '';
            $function = $trace['function'] ?? '';
            $file = $trace['file'] ?? '';
            $line = $trace['line'] ?? 0;

            // 跳过PDO内部调用和无用的框架函数
            if (in_array($class, $skipClasses) || in_array($function, $skipFunctions)) {
                continue;
            }

            // 跳过匿名函数
            if (strpos($function, '{closure}') !== false) {
                continue;
            }

            // 简化文件路径（相对路径）
            if ($file) {
                $file = $this->simplifyFilePath($file);
            }

            // 如果是框架核心文件，我们可以考虑是否跳过
            // 如果希望看到所有调用，可以注释掉下面几行
            if (
                strpos($file, 'XQPF/Core/') === 0 &&
                !in_array($function, ['find', 'first', 'get', 'all', 'save', 'update', 'delete'])
            ) {
                // 继续显示，但可以标记
            }

            $cleanedStack[] = [
                'file' => $file,
                'line' => $line,
                'class' => $class,
                'function' => $function,
                'type' => $trace['type'] ?? '', // '->' 或 '::'
                'index' => $index // 保持顺序
            ];
        }

        return $cleanedStack;
    }

    /**
     * 简化文件路径
     */
    private function simplifyFilePath(string $file): string
    {
        // 如果是框架目录下的文件，显示相对路径
        if (defined('FRAMEWORK_DIR') && strpos($file, FRAMEWORK_DIR) === 0) {
            return str_replace(FRAMEWORK_DIR . '/', '', $file);
        }

        // 返回原始文件路径
        return $file;
    }

    /**
     * 简化调用堆栈信息，便于日志记录
     */
    private function simplifyCallStack(array $callStack): array
    {
        $simplified = [];

        foreach ($callStack as $trace) {
            $item = '';

            if (!empty($trace['class'])) {
                $item .= $trace['class'] . $trace['type'] . $trace['function'];
            } else {
                $item .= $trace['function'];
            }

            $item .= ' at ' . $trace['file'] . ':' . $trace['line'];
            $simplified[] = $item;
        }

        return $simplified;
    }

    /**
     * 获取主要调用者（第一个非 PDO 类）
     */
    private function getMainCaller(array $callStack): string
    {
        if (empty($callStack)) {
            return 'unknown:0';
        }

        $firstCaller = $callStack[0];
        return basename($firstCaller['file']) . ':' . $firstCaller['line'];
    }

    public function bindParam(
        $param,
        &$var,
        $type = PDO::PARAM_STR,
        $maxLength = 0,  // 将 null 改为 0
        $driverOptions = null
    ): bool {
        $this->boundParams[$param] = $var;
        return parent::bindParam($param, $var, $type, $maxLength, $driverOptions);
    }

    public function bindValue($param, $value, $type = PDO::PARAM_STR): bool
    {
        $this->boundParams[$param] = $value;
        return parent::bindValue($param, $value, $type);
    }

    /**
     * 生成调用堆栈的字符串表示（便于阅读）
     */
    private function formatCallStack(array $callStack): string
    {
        $lines = [];
        foreach ($callStack as $index => $trace) {
            $call = '';
            if (!empty($trace['class'])) {
                $call .= $trace['class'] . $trace['type'] . $trace['function'];
            } else {
                $call .= $trace['function'];
            }
            $lines[] = sprintf(
                '#%d %s at %s:%s',
                $index,
                $call,
                $trace['file'],
                $trace['line']
            );
        }
        return implode(PHP_EOL, $lines);
    }
}
