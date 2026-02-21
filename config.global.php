<?php

/**
 * 当前程序根目录
 * 
 * @var string
 */
define('FRAMEWORK_DIR', dirname(__FILE__));

/**
 * 定义版本
 * 
 * @var int
 */
define('FRAMEWORK_VERSION', '1.0.0.0');

/**
 * 是否开启DEBUG
 * 
 * @var bool
 */
define('FRAMEWORK_DEBUG', false);

/**
 * 当前系统文件目录
 * 
 * @var string
 */
define('FRAMEWORK_SYSTEM_DIR', FRAMEWORK_DIR . '/System');

/**
 * 当前核心目录
 * 
 * @var string
 */
define('FRAMEWORK_CORE_DIR', FRAMEWORK_DIR . '/System/Core');

/**
 * 应用文件目录
 * 
 * @var string
 */
define('FRAMEWORK_APP_PATH', FRAMEWORK_DIR . '/App');

/**
 * 日志目录
 * 
 * @var string
 */
define('FRAMEWORK_LOG_DIR', FRAMEWORK_DIR . '/Writable/logs');

/**
 * 数据库配置
 * 
 * @var array
 */
define('FRAMEWORK_DATABASE', [
    'driver' => 'mysql',
    'host' => 'localhost',
    'dbname' => 'dbname',
    'username' => 'username',
    'password' => 'password',
]);

/**
 * Redis配置
 * 
 * @var array
 */
define('FRAMEWORK_REDIS', [
    'host' => '127.0.0.1',
    'port' => 6379,
    'password' => null,
    'database' => 0,
    'timeout' => 2.5
]);