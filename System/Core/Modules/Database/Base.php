<?php

namespace XQPF\Core\Modules\Database;

use Exception;
use PDO;

/**
 * 数据库基类
 */
class Base
{
    protected array $config;
    protected static array $driverInstances = [];

    /**
     * 构造函数
     *
     * @param array $config 数据库配置
     */
    public function __construct(?array $config = null)
    {
        $this->config = $config ?? FRAMEWORK_DATABASE;
    }

    /**
     * 获取数据库实例
     *
     * @return MySQL|SQLite|RedisDB
     * @throws Exception
     */
    public function getInstance(): MySQL|SQLite|RedisDB
    {
        // 根据配置生成唯一标识符，防止不同数据库混淆
        $configKey = md5(serialize($this->config));

        if (!isset(self::$driverInstances[$configKey])) {
            self::$driverInstances[$configKey] = match ($this->config['driver']) {
                'mysql'  => MySQL::getInstance($this->config),
                'sqlite' => SQLite::getInstance($this->config),
                'redis'  => RedisDB::getInstance($this->config),
                default  => throw new Exception('不支持的数据库驱动: ' . $this->config['driver']),
            };
        }

        return self::$driverInstances[$configKey];
    }

    /**
     * 获取 PDO 连接
     */
    public function getConnection(): PDO
    {
        return $this->getInstance()->getConnection();
    }

    /**
     * 执行原生 SQL 查询
     *
     * @param string $sql SQL 查询语句
     * @param array $params 查询参数
     * @param bool $fetchAll 是否获取所有结果
     * @return array|int 查询结果数组或受影响的行数
     * @throws Exception
     */
    public function query(string $sql, array $params = [], bool $fetchAll = true): array|int
    {
        $connection = $this->getConnection();
        $stmt = $connection->prepare($sql);
        $stmt->execute($params);

        // 判断是否是 SELECT 查询
        if (stripos(trim($sql), 'SELECT') === 0) {
            return $fetchAll ? $stmt->fetchAll(PDO::FETCH_ASSOC) : $stmt->fetch(PDO::FETCH_ASSOC);
        }

        // 对于非 SELECT 查询，返回受影响的行数
        return $stmt->rowCount();
    }

    /**
     * 执行原生 SQL 查询并返回单条结果
     *
     * @param string $sql SQL 查询语句
     * @param array $params 查询参数
     * @return array|null 查询结果(单条记录)或null(无结果)
     * @throws Exception
     */
    public function queryOne(string $sql, array $params = []): ?array
    {
        $result = $this->query($sql, $params, false);
        return $result ?: null;
    }

    /**
     * 执行 SELECT 查询
     *
     * @param string $table 表名
     * @param array $columns 要查询的列
     * @param array $conditions 查询条件
     * @param string $orderBy 排序条件
     * @return array 查询结果
     * @throws Exception
     */
    public function select(string $table, array $columns = ['*'], array $conditions = [], string $orderBy = ''): array
    {
        $connection = $this->getConnection();
        $columnString = implode(', ', $columns);
        $whereClause = '';
        $params = [];

        if (!empty($conditions)) {
            $whereParts = [];
            foreach ($conditions as $key => $value) {
                if (is_array($value) && isset($value['operator'])) {
                    // 支持操作符查询
                    $operator = $value['operator'];
                    $paramValue = $value['value'];
                    $whereParts[] = "$key $operator :$key";
                    $params[":$key"] = $paramValue;
                } else {
                    // 默认等值查询
                    $whereParts[] = "$key = :$key";
                    $params[":$key"] = $value;
                }
            }
            $whereClause = 'WHERE ' . implode(' AND ', $whereParts);
        }

        $sql = "SELECT $columnString FROM $table $whereClause";

        if (!empty($orderBy)) {
            $sql .= " ORDER BY $orderBy";
        }

        $stmt = $connection->prepare($sql);
        $stmt->execute($params);
        $result = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return $result;
    }

    /**
     * 执行 SELECT 查询（增强版）
     *
     * @param string $table 表名
     * @param array $columns 要查询的列
     * @param array $conditions 查询条件
     * @param string $orderBy 排序条件
     * @param int $limit 限制条数
     * @return array 查询结果
     * @throws Exception
     */
    public function selectWhere(string $table, array $columns = ['*'], array $conditions = [], string $orderBy = '', int $limit = 0): array
    {
        $connection = $this->getConnection();
        $columnString = implode(', ', $columns);
        $whereClause = '';
        $params = [];

        if (!empty($conditions)) {
            $whereParts = [];
            $paramIndex = 0;

            foreach ($conditions as $key => $value) {
                $paramName = ':param_' . $paramIndex++;

                if (is_array($value) && isset($value['operator'])) {
                    // 支持操作符查询: ['id' => ['operator' => '>', 'value' => 5]]
                    $operator = $value['operator'];
                    $paramValue = $value['value'];
                    $whereParts[] = "$key $operator $paramName";
                    $params[$paramName] = $paramValue;
                } else {
                    // 默认等值查询
                    $whereParts[] = "$key = $paramName";
                    $params[$paramName] = $value;
                }
            }
            $whereClause = 'WHERE ' . implode(' AND ', $whereParts);
        }

        $sql = "SELECT $columnString FROM $table $whereClause";

        if (!empty($orderBy)) {
            $sql .= " ORDER BY $orderBy";
        }

        if ($limit > 0) {
            $sql .= " LIMIT $limit";
        }

        $stmt = $connection->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * 执行 INSERT 查询
     *
     * @param string $table 表名
     * @param array $data 要插入的数据
     * @return int 插入的记录 ID
     * @throws Exception
     */
    public function insert(string $table, array $data): int
    {
        $connection = $this->getConnection();
        $columns = array_keys($data);
        $values = array_values($data);
        $columnString = implode(', ', $columns);
        $placeholderString = ':' . implode(', :', $columns);
        $params = array_combine(array_map(function ($col) {
            return ":$col";
        }, $columns), $values);

        $sql = "INSERT INTO $table ($columnString) VALUES ($placeholderString)";
        $stmt = $connection->prepare($sql);
        $stmt->execute($params);

        return $connection->lastInsertId();
    }

    /**
     * 执行 UPDATE 查询
     *
     * @param string $table 表名
     * @param array $data 要更新的数据
     * @param array $conditions 更新条件
     * @return int 受影响的行数
     * @throws Exception
     */
    public function update(string $table, array $data, array $conditions): int
    {
        $connection = $this->getConnection();
        $setClause = '';
        $whereClause = '';
        $params = [];

        if (!empty($data)) {
            $setParts = [];
            foreach ($data as $key => $value) {
                $setParts[] = "$key = :$key";
                $params[":$key"] = $value;
            }
            $setClause = 'SET ' . implode(', ', $setParts);
        }

        if (!empty($conditions)) {
            $whereParts = [];
            foreach ($conditions as $key => $value) {
                $whereParts[] = "$key = :where_$key";
                $params[":where_$key"] = $value;
            }
            $whereClause = 'WHERE ' . implode(' AND ', $whereParts);
        }

        $sql = "UPDATE $table $setClause $whereClause";
        $stmt = $connection->prepare($sql);
        $stmt->execute($params);

        return $stmt->rowCount();
    }

    /**
     * 执行 DELETE 查询
     *
     * @param string $table 表名
     * @param array $conditions 删除条件
     * @return int 受影响的行数
     * @throws Exception
     */
    public function delete(string $table, array $conditions): int
    {
        $connection = $this->getConnection();
        $whereClause = '';
        $params = [];

        if (!empty($conditions)) {
            $whereParts = [];
            foreach ($conditions as $key => $value) {
                $whereParts[] = "$key = :$key";
                $params[":$key"] = $value;
            }
            $whereClause = 'WHERE ' . implode(' AND ', $whereParts);
        }

        $sql = "DELETE FROM $table $whereClause";
        $stmt = $connection->prepare($sql);
        $stmt->execute($params);

        return $stmt->rowCount();
    }

    /**
     * 计算记录数量
     *
     * @param string $table 表名
     * @param array $conditions 查询条件
     * @return int 记录数量
     * @throws Exception
     */
    public function count(string $table, array $conditions = []): int
    {
        $connection = $this->getConnection();
        $whereClause = '';
        $params = [];

        if (!empty($conditions)) {
            $whereParts = [];
            foreach ($conditions as $key => $value) {
                $whereParts[] = "$key = :$key";
                $params[":$key"] = $value;
            }
            $whereClause = 'WHERE ' . implode(' AND ', $whereParts);
        }

        $sql = "SELECT COUNT(*) FROM $table $whereClause";
        $stmt = $connection->prepare($sql);
        $stmt->execute($params);

        return (int)$stmt->fetchColumn();
    }

    /**
     * 随机查询一条记录
     *
     * @param string $table 表名
     * @param array $columns 要查询的列
     * @param array $conditions 查询条件
     * @return array|null 查询结果(单条记录)或null(无结果)
     * @throws Exception
     */
    public function selectRandom(string $table, array $columns = ['*'], array $conditions = []): ?array
    {
        $connection = $this->getConnection();
        $columnString = implode(', ', $columns);
        $whereClause = '';
        $params = [];

        if (!empty($conditions)) {
            $whereParts = [];
            foreach ($conditions as $key => $value) {
                $whereParts[] = "$key = :$key";
                $params[":$key"] = $value;
            }
            $whereClause = 'WHERE ' . implode(' AND ', $whereParts);
        }

        // 根据数据库类型使用不同的随机函数
        $randomFunction = $this->config['driver'] === 'mysql' ? 'RAND()' : 'RANDOM()';

        $sql = "SELECT $columnString FROM $table $whereClause ORDER BY $randomFunction LIMIT 1";
        $stmt = $connection->prepare($sql);
        $stmt->execute($params);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        return $result ?: null;
    }

    /**
     * 开始事务
     *
     * @return bool
     * @throws Exception
     */
    public function beginTransaction(): bool
    {
        return $this->getConnection()->beginTransaction();
    }

    /**
     * 提交事务
     *
     * @return bool
     * @throws Exception
     */
    public function commit(): bool
    {
        return $this->getConnection()->commit();
    }

    /**
     * 回滚事务
     *
     * @return bool
     * @throws Exception
     */
    public function rollBack(): bool
    {
        return $this->getConnection()->rollBack();
    }
}
