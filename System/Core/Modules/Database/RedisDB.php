<?php

namespace XQPF\Core\Modules\Database;

use Redis;
use RedisException;

/**
 * Redis 数据库类
 *
 * 该类提供了对 Redis 数据库的基本操作，包括连接、字符串、哈希、列表、集合等操作。
 * 
 * @package XQPF\Core\Modules\Database
 */
class RedisDB
{
    private Redis $connection;
    private array $config;
    private static array $instances = [];

    private function __construct(?array $config = null)
    {
        $this->config = $config;

        try {
            $this->connection = new Redis();

            $host = $this->config['host'] ?? '127.0.0.1';
            $port = $this->config['port'] ?? 6379;
            $timeout = $this->config['timeout'] ?? 2.5;
            $password = $this->config['password'] ?? null;
            $database = $this->config['database'] ?? 0;

            // 连接Redis
            if (!$this->connection->connect($host, $port, $timeout)) {
                throw new RedisException("无法连接到Redis服务器: {$host}:{$port}");
            }

            // 认证
            if ($password && !$this->connection->auth($password)) {
                throw new RedisException("Redis认证失败");
            }

            // 选择数据库
            if (!$this->connection->select($database)) {
                throw new RedisException("无法选择Redis数据库: {$database}");
            }
        } catch (RedisException $e) {
            throw new RedisException('Redis数据库错误：' . $e->getMessage());
        }
    }

    /**
     * 获取 Redis 实例
     *
     * @param array|null $config 数据库配置
     * @return RedisDB
     */
    public static function getInstance(?array $config = null): RedisDB
    {
        $configKey = md5(serialize($config ?? FRAMEWORK_DATABASE));

        if (!isset(self::$instances[$configKey])) {
            self::$instances[$configKey] = new self($config);
        }

        return self::$instances[$configKey];
    }

    /**
     * 获取 Redis 连接
     *
     * @return Redis
     */
    public function getConnection(): Redis
    {
        return $this->connection;
    }

    /**
     * 设置字符串值
     *
     * @param string $key 键名
     * @param mixed $value 值
     * @param int $ttl 过期时间(秒)
     * @return bool
     */
    public function set(string $key, mixed $value, int $ttl = 0): bool
    {
        if (is_array($value) || is_object($value)) {
            $value = serialize($value);
        }

        if ($ttl > 0) {
            return $this->connection->setex($key, $ttl, $value);
        }

        return $this->connection->set($key, $value);
    }

    /**
     * 获取字符串值
     *
     * @param string $key 键名
     * @return mixed
     */
    public function get(string $key)
    {
        $value = $this->connection->get($key);

        // 尝试反序列化，如果失败直接返回原始数据
        $unserialized = @unserialize($value);
        if ($unserialized || $value === 'b:0;') {
            return $unserialized;
        }

        return $value;
    }

    /**
     * 删除键
     *
     * @param string|array $keys 键名或键名数组
     * @return int 删除的键数量
     */
    public function delete(string|array $keys): int
    {
        return $this->connection->del((array)$keys);
    }

    /**
     * 检查键是否存在
     *
     * @param string $key 键名
     * @return bool
     */
    public function exists(string $key): bool
    {
        return (bool)$this->connection->exists($key);
    }

    /**
     * 设置键的过期时间
     *
     * @param string $key 键名
     * @param int $seconds 过期时间(秒)
     * @return bool
     */
    public function expire(string $key, int $seconds): bool
    {
        return $this->connection->expire($key, $seconds);
    }

    /**
     * 哈希表设置字段值
     *
     * @param string $key 哈希表键名
     * @param string $field 字段名
     * @param mixed $value 值
     * @return bool
     */
    public function hSet(string $key, string $field, $value): bool
    {
        if (is_array($value) || is_object($value)) {
            $value = serialize($value);
        }

        return $this->connection->hSet($key, $field, $value);
    }

    /**
     * 哈希表获取字段值
     *
     * @param string $key 哈希表键名
     * @param string $field 字段名
     * @return mixed
     */
    public function hGet(string $key, string $field)
    {
        $value = $this->connection->hGet($key, $field);

        $unserialized = @unserialize($value);
        if ($unserialized !== false || $value === 'b:0;') {
            return $unserialized;
        }

        return $value;
    }

    /**
     * 哈希表获取所有字段和值
     *
     * @param string $key 哈希表键名
     * @return array
     */
    public function hGetAll(string $key): array
    {
        return $this->connection->hGetAll($key);
    }

    /**
     * 列表左推入元素
     *
     * @param string $key 列表键名
     * @param mixed $value 值
     * @return int 列表长度
     */
    public function lPush(string $key, $value): int
    {
        if (is_array($value) || is_object($value)) {
            $value = serialize($value);
        }

        return $this->connection->lPush($key, $value);
    }

    /**
     * 列表右弹出元素
     *
     * @param string $key 列表键名
     * @return mixed
     */
    public function rPop(string $key)
    {
        $value = $this->connection->rPop($key);

        $unserialized = @unserialize($value);
        if ($unserialized !== false || $value === 'b:0;') {
            return $unserialized;
        }

        return $value;
    }

    /**
     * 获取列表范围
     *
     * @param string $key 列表键名
     * @param int $start 起始索引
     * @param int $end 结束索引
     * @return array
     */
    public function lRange(string $key, int $start = 0, int $end = -1): array
    {
        return $this->connection->lRange($key, $start, $end);
    }

    /**
     * 集合添加元素
     *
     * @param string $key 集合键名
     * @param mixed $value 值
     * @return int 添加的元素数量
     */
    public function sAdd(string $key, $value): int
    {
        if (is_array($value)) {
            $result = 0;
            foreach ($value as $item) {
                $result += $this->connection->sAdd($key, $item);
            }
            return $result;
        }

        if (is_object($value)) {
            $value = serialize($value);
        }

        return $this->connection->sAdd($key, $value);
    }

    /**
     * 获取集合所有成员
     *
     * @param string $key 集合键名
     * @return array
     */
    public function sMembers(string $key): array
    {
        return $this->connection->sMembers($key);
    }

    /**
     * 发布消息到频道
     *
     * @param string $channel 频道名
     * @param string $message 消息
     * @return int 接收到消息的客户端数量
     */
    public function publish(string $channel, string $message): int
    {
        return $this->connection->publish($channel, $message);
    }

    /**
     * 获取Redis信息
     *
     * @param string $section 信息章节
     * @return array
     */
    public function info(string $section = 'default'): array
    {
        return $this->connection->info($section);
    }

    /**
     * 清空当前数据库
     *
     * @return bool
     */
    public function flushDB(): bool
    {
        return $this->connection->flushDB();
    }

    /**
     * 关闭连接
     */
    public function close(): void
    {
        $this->connection->close();
    }

    /**
     * 魔术方法，直接调用Redis原生方法
     *
     * @param string $method 方法名
     * @param array $parameters 参数
     * @return mixed
     */
    public function __call(string $method, array $parameters)
    {
        return call_user_func_array([$this->connection, $method], $parameters);
    }
}
