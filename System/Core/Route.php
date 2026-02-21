<?php

namespace XQPF\Core;

use Exception;
use ReflectionClass;
use ReflectionMethod;
use XQPF\Core\Attributes\RouteAttribute;

/**
 * 路由处理类
 */
class Route
{
    private string $currentUri;
    private string $currentMethod;

    public function __construct()
    {
        $this->currentUri = filter_var($_SERVER['REQUEST_URI'], FILTER_SANITIZE_URL);
        $this->currentMethod = $_SERVER['REQUEST_METHOD'];
    }

    /**
     * 处理当前请求的路由
     */
    public function processRoutes(): void
    {
        $handler = $this->findHandlerByAttribute();
        if ($handler) {
            list($controllerClass, $methodName) = $handler;

            if (!class_exists($controllerClass)) {
                throw new Exception("404 Not Found: 控制器类 $controllerClass 不存在！");
            }

            $controller = new $controllerClass();

            if (!method_exists($controller, $methodName)) {
                throw new Exception("404 Not Found: 控制器 $controllerClass 中不存在方法 $methodName ！");
            }

            $controller->$methodName();

            // 调试栏（如果有）
            $helpers = new \XQPF\Core\Helpers\Helpers();
            $helpers->debugBar();
        } else {
            http_response_code(404);
            exit("404 Not Found: 没有找到匹配的路由规则！URI: {$this->currentUri} ({$this->currentMethod})");
        }
    }

    /**
     * 基于属性挂钩查找匹配的处理器
     */
    private function findHandlerByAttribute(): ?array
    {
        $controllerDir = FRAMEWORK_APP_PATH. '/Controller';
        $controllerFiles = glob($controllerDir . '/*.php');

        foreach ($controllerFiles as $file) {
            $className = 'App\\Controller\\' . basename($file, '.php');
            $reflectionClass = new ReflectionClass($className);

            foreach ($reflectionClass->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
                $attributes = $method->getAttributes(RouteAttribute::class);
                foreach ($attributes as $attribute) {
                    $route = $attribute->newInstance();

                    // 检查路径和方法是否匹配
                    if ($this->matchRoute($route->path, $route->method)) {
                        return [$className, $method->getName()];
                    }
                }
            }
        }

        return null;
    }

    /**
     * 检查路由是否匹配
     */
    private function matchRoute(string $routePath, string $routeMethod): bool
    {
        if ($this->currentMethod !== strtoupper($routeMethod)) {
            return false;
        }

        $uriWithoutQuery = strtok($this->currentUri, '?');
        $pattern = '#^' . str_replace('/', '\/', $routePath) . '$#';

        return preg_match($pattern, $uriWithoutQuery) === 1;
    }
}
