<?php

namespace XQPF\Core\Modules\Database;

use PDO;
use PDOException;

/**
 * MySQL 数据库类
 *
 * 该类提供了对 MySQL 数据库的基本操作，包括连接、查询等。
 *
 * @package XQPF\Core\Modules\Database
 */
class MySQL
{
    private $connection;

    private function __construct($config = FRAMEWORK_DATABASE)
    {
        try {
            $dsn = 'mysql:host=' . $config['host'] . ';dbname=' . $config['dbname'];
            $username = $config['username'];
            $password = $config['password'];
            $options = [];

            $this->connection = new PDO($dsn, $username, $password, $options);
            $this->connection->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch (PDOException $e) {
            throw new PDOException($e->getMessage());
        }
    }

    /**
     * 获取 MySQL 实例
     *
     * @return MySQL
     */
    public static function getInstance($config = FRAMEWORK_DATABASE): MySQL
    {
        return new MySQL($config);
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
