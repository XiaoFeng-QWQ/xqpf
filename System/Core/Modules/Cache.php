<?php

namespace XQPF\Core\Modules;

use App\Config\AppConfig;
use Exception;
use XQPF\Core\Modules\Database\RedisDB;

/**
 * 缓存类
 * 
 * 该类提供了基本的文件缓存和Redis缓存功能，支持设置、获取、删除和清空缓存项。
 * 文件缓存包含缓存索引功能，自动清理过期缓存。
 * 
 * @package XQPF\Core\Modules
 */
class Cache
{
    private array $config;
    private bool $enabled;
    private string $driver;
    private string $indexFile;
    private array $cacheIndex;
    private RedisDB $redis;

    public function __construct(array $config)
    {
        $this->config = $config;
        $this->enabled = $this->config['enabled'] ?? false;
        $this->driver = $this->config['driver'] ?? 'file';

        if ($this->enabled) {
            switch ($this->driver) {
                case 'redis':
                    $this->initRedis();
                    break;
                case 'file':
                default:
                    $this->initFileCache();
                    break;
            }
        }
    }

    /**
     * 初始化 Redis 缓存
     */
    private function initRedis(): void
    {
        try {
            $this->redis = RedisDB::getInstance(FRAMEWORK_REDIS);
        } catch (Exception $e) {
            throw new Exception("Redis缓存初始化失败: " . $e->getMessage());
        }
    }

    /**
     * 初始化文件缓存
     */
    private function initFileCache(): void
    {
        // 确保缓存目录存在
        if (!is_dir($this->config['path'])) {
            if (!mkdir($this->config['path'], 0755, true)) {
                throw new Exception('无法创建缓存目录');
            }
        }

        // 初始化缓存索引
        $this->indexFile = $this->config['path'] . '/.cache_index.json';
        $this->loadCacheIndex();

        // 自动清理过期缓存
        $this->autoCleanExpiredCache();
    }

    /**
     * 检查缓存是否启用
     * 
     * @return bool
     */
    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    /**
     * 获取缓存项
     * 
     * @param string $key 缓存键
     * @return mixed 缓存值
     */
    public function get(string $key): mixed
    {
        if (!$this->enabled) {
            return null;
        }

        switch ($this->driver) {
            case 'redis':
                $value = $this->redis->get($this->getPrefixedKey($key));
                break;
            case 'file':
            default:
                $file = $this->getCacheFilePath($key);
                if (!file_exists($file)) {
                    return null;
                }
                $data = unserialize(file_get_contents($file));
                // 检查是否过期
                if (time() > $data['expire']) {
                    $this->deleteFile($key);
                    return null;
                }
                $value = $data['content'];
                break;
        }

        // 如果是字符串，尝试解码
        if (is_string($value)) {
            $decoded = base64_decode($value, true);
            if ($decoded !== false) {
                return $decoded;
            }
        }

        return $value;
    }

    /**
     * 设置缓存项
     * 
     * @param string $key 缓存键
     * @param mixed $value 缓存值
     * @param int|null $ttl 缓存过期时间（秒）
     * @return bool 是否成功设置缓存
     */
    public function set(string $key, mixed $value, ?int $ttl = null): bool
    {
        if (!$this->enabled) {
            return false;
        }

        $ttl = $ttl ?? $this->config['ttl'];

        // 只对字符串进行编码，其他类型保持原样
        if (is_string($value)) {
            $value = base64_encode($value);
        }

        switch ($this->driver) {
            case 'redis':
                return $this->setRedis($key, $value, $ttl);
            case 'file':
            default:
                return $this->setFile($key, $value, $ttl);
        }
    }

    /**
     * 删除缓存项
     * 
     * @param string $key 缓存键
     * @return bool 是否成功删除缓存
     */
    public function delete(string $key): bool
    {
        if (!$this->enabled) {
            return false;
        }

        switch ($this->driver) {
            case 'redis':
                return $this->deleteRedis($key);
            case 'file':
            default:
                return $this->deleteFile($key);
        }
    }

    /**
     * 清空所有缓存
     * 
     * @return bool 是否成功清空缓存
     */
    public function clear(): bool
    {
        if (!$this->enabled) {
            return false;
        }

        switch ($this->driver) {
            case 'redis':
                return $this->clearRedis();
            case 'file':
            default:
                return $this->clearFile();
        }
    }

    /**
     * Redis 缓存设置
     */
    private function setRedis(string $key, mixed $value, int $ttl): bool
    {
        return $this->redis->set($this->getPrefixedKey($key), $value, $ttl);
    }

    /**
     * Redis 缓存删除
     */
    private function deleteRedis(string $key): bool
    {
        return $this->redis->delete($this->getPrefixedKey($key)) > 0;
    }

    /**
     * Redis 缓存清空
     */
    private function clearRedis(): bool
    {
        return $this->redis->flushDB();
    }

    /**
     * 文件缓存设置
     */
    private function setFile(string $key, mixed $value, int $ttl): bool
    {
        $file = $this->getCacheFilePath($key);
        $expireTime = time() + $ttl;

        $data = [
            'content' => $value,
            'expire' => $expireTime
        ];

        $result = file_put_contents($file, serialize($data), LOCK_EX) !== false;

        // 更新缓存索引
        $this->updateCacheIndex($key, $file, $expireTime);

        return $result;
    }

    /**
     * 文件缓存删除
     */
    private function deleteFile(string $key): bool
    {
        $file = $this->getCacheFilePath($key);
        $result = false;

        if (file_exists($file)) {
            $result = unlink($file);
        }

        if ($result) {
            // 从缓存索引中移除
            $this->removeFromCacheIndex($key);
        }

        return $result;
    }

    /**
     * 文件缓存清空
     */
    private function clearFile(): bool
    {
        $files = glob($this->config['path'] . '/' . $this->config['prefix'] . '*');
        $success = true;
        foreach ($files as $file) {
            if (is_file($file)) {
                $success = $success && unlink($file);
            }
        }

        if ($success) {
            // 清空缓存索引
            $this->cacheIndex = [];
            $this->saveCacheIndex();
        }

        return $success;
    }

    /**
     * 获取带前缀的缓存键（用于 Redis）
     */
    private function getPrefixedKey(string $key): string
    {
        return $this->config['prefix'] . md5($key);
    }

    /**
     * 获取缓存文件路径（用于文件缓存）
     */
    private function getCacheFilePath(string $key): string
    {
        $safeKey = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $key);
        return $this->config['path'] . '/' . $this->config['prefix'] . md5($safeKey) . '.cache';
    }

    /**
     * 加载缓存索引
     */
    private function loadCacheIndex(): void
    {
        if (file_exists($this->indexFile)) {
            $content = file_get_contents($this->indexFile);
            $this->cacheIndex = json_decode($content, true) ?? [];
        } else {
            $this->cacheIndex = [];
        }
    }

    /**
     * 保存缓存索引
     */
    private function saveCacheIndex(): void
    {
        file_put_contents($this->indexFile, json_encode($this->cacheIndex, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
    }

    /**
     * 更新缓存索引
     */
    private function updateCacheIndex(string $key, string $file, int $expireTime): void
    {
        $this->cacheIndex[$key] = [
            'file' => $file,
            'expire' => $expireTime,
            'created' => time()
        ];
        $this->saveCacheIndex();
    }

    /**
     * 从缓存索引中移除
     */
    private function removeFromCacheIndex(string $key): void
    {
        if (isset($this->cacheIndex[$key])) {
            unset($this->cacheIndex[$key]);
            $this->saveCacheIndex();
        }
    }

    /**
     * 自动清理过期缓存
     */
    private function autoCleanExpiredCache(): void
    {
        $currentTime = time();
        $expiredKeys = [];

        foreach ($this->cacheIndex as $key => $info) {
            if ($currentTime > $info['expire']) {
                // 删除过期的缓存文件
                if (file_exists($info['file'])) {
                    @unlink($info['file']);
                }
                $expiredKeys[] = $key;
            }
        }

        // 从索引中移除过期项
        if (!empty($expiredKeys)) {
            foreach ($expiredKeys as $key) {
                unset($this->cacheIndex[$key]);
            }
            $this->saveCacheIndex();
        }
    }

    /**
     * 获取缓存统计信息
     */
    public function getStats(): array
    {
        if (!$this->enabled) {
            return ['enabled' => false];
        }

        $stats = [
            'enabled' => true,
            'driver' => $this->driver
        ];

        switch ($this->driver) {
            case 'redis':
                try {
                    $stats['info'] = $this->redis->info();
                } catch (Exception $e) {
                    $stats['error'] = $e->getMessage();
                }
                break;
            case 'file':
                $stats['file_count'] = count($this->cacheIndex);
                $stats['cache_size'] = $this->getFileCacheSize();
                break;
        }

        return $stats;
    }

    /**
     * 获取文件缓存总大小
     */
    private function getFileCacheSize(): int
    {
        $size = 0;
        foreach ($this->cacheIndex as $info) {
            if (file_exists($info['file'])) {
                $size += filesize($info['file']);
            }
        }
        return $size;
    }
}
