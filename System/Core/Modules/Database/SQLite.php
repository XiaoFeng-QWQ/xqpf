<?php

namespace XQPF\Core\Modules\Database;

use PDO;
use PDOException;

/**
 * SQLite 数据库类
 *
 * 该类提供了对 SQLite 数据库的基本操作，包括连接、查询等。
 * 
 * @package XQPF\Core\Modules\Database
 */
class SQLite
{
    private $connection;

    private function __construct($config = FRAMEWORK_DATABASE)
    {
        try {
            // https://www.cnblogs.com/sinpoo/p/15970396.html
            $this->connection = new PDO('sqlite:' . FRAMEWORK_DIR . $config['host']);
            $this->connection->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->connection->exec('PRAGMA busy_timeout = 5000; PRAGMA journal_mode = WAL; PRAGMA synchronous = OFF;');
        } catch (PDOException $e) {
            throw new PDOException('SQLite数据库错误：' . $e->getMessage());
        }
    }

    /**
     * 获取 SQLite 实例
     *
     * @return SQLite
     */
    public static function getInstance($config = FRAMEWORK_DATABASE): SQLite
    {
        return new SQLite($config);
    }

    /**
     * 获取数据库连接
     *
     * @return PDO
     */
    public function getConnection(): PDO
    {
        // 调试模式下记录查询
        if (defined('FRAMEWORK_DEBUG') && FRAMEWORK_DEBUG) {
            $this->connection->setAttribute(PDO::ATTR_STATEMENT_CLASS, [DebugPDOStatement::class, [$this->connection]]);
        }
        return $this->connection;
    }
}
