<?php

namespace XQPF\Core\Helpers;

use XQPF\Core\Services\CsrfService;
use XQPF\Core\Helpers\HtmlBuilderHelper;

/**
 * CSRF助手函数
 */
class CsrfHelper
{
    private static HtmlBuilderHelper $htmlBuilder;

    /**
     * 初始化HTML构建器
     */
    private static function initHtmlBuilder(): void
    {
        if (!self::$htmlBuilder) {
            self::$htmlBuilder = new HtmlBuilderHelper();
        }
    }

    /**
     * 生成CSRF令牌字段（使用HtmlBuilderHelper）
     */
    public static function field(string $formId = '', array $attributes = []): string
    {

        $sessionId = session_id();

        $csrfService = new CsrfService();
        $token = $csrfService->generateToken($sessionId, $formId);

        self::initHtmlBuilder();

        // 合并默认属性
        $defaultAttributes = [
            'type' => 'hidden',
            'name' => 'csrf_token',
            'value' => $token,
            'id' => 'csrf_token_' . ($formId ?: 'default'),
            'class' => 'csrf-token-field'
        ];

        $attributes = array_merge($defaultAttributes, $attributes);

        return self::$htmlBuilder->reset()
            ->input('hidden', 'csrf_token', $token, $attributes)
            ->getHtml();
    }

    /**
     * 生成CSRF meta标签
     */
    public static function metaTag(): string
    {

        $sessionId = session_id();

        $csrfService = new CsrfService();

        return $csrfService->getMetaTag($sessionId);
    }

    /**
     * 生成表单包装器
     */
    public static function formWrapper(
        string $formId,
        string $content = '',
        array $formAttributes = []
    ): string {

        $sessionId = session_id();

        $csrfService = new CsrfService();

        return $csrfService->getFormWrapper($sessionId, $formId, $content, $formAttributes);
    }

    /**
     * 生成AJAX设置脚本
     */
    public static function ajaxSetup(): string
    {

        $sessionId = session_id();

        $csrfService = new CsrfService();

        return $csrfService->getAjaxSetupScript($sessionId);
    }

    /**
     * 验证CSRF令牌
     */
    public static function validate(string $token, string $formId = ''): bool
    {

        $sessionId = session_id();

        $csrfService = new CsrfService();
        return $csrfService->validateToken($sessionId, $token, $formId);
    }

    /**
     * 获取CSRF令牌值
     */
    public static function token(string $formId = ''): string
    {

        $sessionId = session_id();

        $csrfService = new CsrfService();
        return $csrfService->generateToken($sessionId, $formId);
    }

    /**
     * 生成带CSRF保护的按钮
     */
    public static function submitButton(
        string $text = '提交',
        array $attributes = [],
        string $formId = ''
    ): string {

        $sessionId = session_id();

        $csrfService = new CsrfService();
        $token = $csrfService->generateToken($sessionId, $formId);

        self::initHtmlBuilder();

        // 添加onclick事件处理CSRF令牌
        $originalOnClick = $attributes['onclick'] ?? '';
        $attributes['onclick'] = "this.form.querySelector('input[name=\"csrf_token\"]').value='{$token}'; {$originalOnClick}";

        // 设置默认属性
        $defaultAttributes = [
            'type' => 'submit',
            'class' => 'btn btn-primary csrf-submit'
        ];

        $attributes = array_merge($defaultAttributes, $attributes);

        return self::$htmlBuilder->reset()
            ->beginTag('button', $attributes)
            ->text($text)
            ->endTag('button')
            ->getHtml();
    }

    /**
     * 生成CSRF保护的表单开始标签
     */
    public static function beginForm(
        string $action = '',
        string $method = 'POST',
        array $attributes = [],
        string $formId = ''
    ): string {

        $sessionId = session_id();

        $csrfService = new CsrfService();
        $token = $csrfService->generateToken($sessionId, $formId);

        self::initHtmlBuilder();

        // 设置表单属性
        $formAttributes = array_merge([
            'action' => $action,
            'method' => $method,
            'id' => $formId ?: 'csrf_form_' . uniqid()
        ], $attributes);

        // 生成表单开始标签和隐藏字段
        $html = self::$htmlBuilder->reset()
            ->beginTag('form', $formAttributes)
            ->input('hidden', 'csrf_token', $token, [
                'id' => 'csrf_token_' . ($formId ?: 'default')
            ])
            ->getHtml();

        return $html;
    }

    /**
     * 生成表单结束标签
     */
    public static function endForm(): string
    {
        self::initHtmlBuilder();

        return self::$htmlBuilder->reset()
            ->endTag('form')
            ->getHtml();
    }
}
