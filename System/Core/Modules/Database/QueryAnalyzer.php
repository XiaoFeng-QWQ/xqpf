<?php

namespace XQPF\Core\Modules\Database;

/**
 * 数据库查询日志分析器
 */
class QueryAnalyzer
{
    /**
     * 分析当天的查询日志
     */
    public static function analyzeToday(): array
    {
        $logFile = FRAMEWORK_DIR . '/Writable/logs/db_' . date('Y-m-d') . '.log';

        if (!file_exists($logFile)) {
            return ['error' => 'Log file not found'];
        }

        $lines = file($logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        $queries = [];

        foreach ($lines as $line) {
            $data = @unserialize($line);
            if ($data !== false) {
                $queries[] = $data;
            }
        }

        return self::analyzeQueries($queries);
    }

    /**
     * 分析查询数据
     */
    private static function analyzeQueries(array $queries): array
    {
        $analysis = [
            'total_queries' => count($queries),
            'total_time' => 0,
            'duplicate_queries' => [],
            'slow_queries' => [],
            'by_caller' => [],
            'call_chains' => []
        ];

        $querySignatures = [];

        foreach ($queries as $query) {
            $analysis['total_time'] += $query['time'];

            // 按调用者统计
            $caller = $query['caller'] ?? 'unknown';
            if (!isset($analysis['by_caller'][$caller])) {
                $analysis['by_caller'][$caller] = 0;
            }
            $analysis['by_caller'][$caller]++;

            // 检测重复查询
            $signature = md5($query['sql'] . json_encode($query['params']));
            if (!isset($querySignatures[$signature])) {
                $querySignatures[$signature] = [];
            }
            $querySignatures[$signature][] = [
                'sql' => $query['sql'],
                'params' => $query['params'],
                'time' => $query['time'],
                'caller' => $query['caller'],
                'timestamp' => $query['timestamp'],
                'stack' => $query['stack'] ?? []
            ];

            // 检测慢查询（超过100ms）
            if ($query['time'] > 0.1) {
                $analysis['slow_queries'][] = [
                    'sql' => $query['sql'],
                    'time' => $query['time'],
                    'caller' => $query['caller']
                ];
            }

            // 记录调用链
            if (isset($query['stack'])) {
                $chainKey = implode(' <- ', array_slice($query['stack'], 0, 3));
                if (!isset($analysis['call_chains'][$chainKey])) {
                    $analysis['call_chains'][$chainKey] = 0;
                }
                $analysis['call_chains'][$chainKey]++;
            }
        }

        // 找出重复的查询
        foreach ($querySignatures as $signature => $instances) {
            if (count($instances) > 1) {
                $analysis['duplicate_queries'][] = [
                    'count' => count($instances),
                    'instances' => $instances,
                    'sql' => $instances[0]['sql'],
                    'total_time' => array_sum(array_column($instances, 'time'))
                ];
            }
        }

        // 按调用次数排序
        arsort($analysis['by_caller']);
        arsort($analysis['call_chains']);

        return $analysis;
    }

    /**
     * 生成分析报告
     */
    public static function generateReport(): string
    {
        $analysis = self::analyzeToday();

        $report = "=== 数据库查询分析报告 ===\n";
        $report .= "总查询数: " . $analysis['total_queries'] . "\n";
        $report .= "总耗时: " . round($analysis['total_time'], 3) . " 秒\n";
        $report .= "平均查询时间: " . round($analysis['total_time'] / max(1, $analysis['total_queries']), 4) . " 秒\n\n";

        if (!empty($analysis['duplicate_queries'])) {
            $report .= "重复查询分析:\n";
            foreach ($analysis['duplicate_queries'] as $dup) {
                $report .= sprintf("  SQL: %s\n", substr($dup['sql'], 0, 100));
                $report .= sprintf("  重复次数: %d, 总耗时: %.4fs\n", $dup['count'], $dup['total_time']);
                if (!empty($dup['instances'][0]['stack'])) {
                    $report .= "调用链: \n" . implode('<br>', array_slice($dup['instances'][0]['stack'], 0, 3)) . "\n";
                }
                $report .= "\n";
            }
        }

        $report .= "按调用者统计:\n";
        foreach ($analysis['by_caller'] as $caller => $count) {
            $report .= sprintf("  %s: %d 次\n", $caller, $count);
        }

        return $report;
    }
}
