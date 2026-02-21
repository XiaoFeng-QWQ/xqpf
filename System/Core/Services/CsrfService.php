<?php

namespace XQPF\Core\Services;

use XQPF\Core\Helpers\HtmlBuilderHelper;
use App\Config\AppConfig;
use XQPF\Core\Helpers\Helpers;
use XQPF\Core\Modules\Cache;

/**
 * CSRF令牌服务
 * 用于生成和验证CSRF令牌，防止跨站请求伪造攻击
 */
class CsrfService
{
    private const TOKEN_PREFIX = 'csrf_token_';
    private const TOKEN_EXPIRY = 3600; // 1小时
    private $cache;
    private HtmlBuilderHelper $htmlBuilder;

    public function __construct()
    {
        $this->cache = new Cache(array_merge(AppConfig::getCacheConfig(), [
            'prefix' => 'csrf_'
        ]));
        $this->htmlBuilder = new HtmlBuilderHelper();
    }

    /**
     * 生成CSRF令牌
     * 
     * @param string $sessionId 会话ID
     * @param string $formId 表单ID（可选，用于特定表单）
     * @return string CSRF令牌
     */
    public function generateToken(string $sessionId, string $formId = ''): string
    {
        $token = Helpers::randomHex();
        $tokenKey = $this->getTokenKey($sessionId, $formId);

        $this->cache->set($tokenKey, $token, self::TOKEN_EXPIRY);

        return $token;
    }

    /**
     * 验证CSRF令牌
     * 
     * @param string $sessionId 会话ID
     * @param string $token 待验证的令牌
     * @param string $formId 表单ID（可选）
     * @return bool 验证结果
     */
    public function validateToken(string $sessionId, string $token, string $formId = ''): bool
    {
        if (empty($token)) {
            return false;
        }

        $tokenKey = $this->getTokenKey($sessionId, $formId);
        $storedToken = $this->cache->get($tokenKey);

        if (!$storedToken) {
            return false;
        }

        // 使用时间安全的比较函数
        $isValid = hash_equals($storedToken, $token);

        if ($isValid) {
            // 验证成功后删除令牌（一次性使用）
            $this->cache->delete($tokenKey);
        }

        return $isValid;
    }

    /**
     * 刷新CSRF令牌（保持原令牌有效）
     * 
     * @param string $sessionId 会话ID
     * @param string $formId 表单ID（可选）
     * @return string 新的令牌
     */
    public function refreshToken(string $sessionId, string $formId = ''): string
    {
        return $this->generateToken($sessionId, $formId);
    }

    /**
     * 获取令牌缓存键名
     */
    private function getTokenKey(string $sessionId, string $formId = ''): string
    {
        $baseKey = self::TOKEN_PREFIX . $sessionId;

        if (!empty($formId)) {
            $baseKey .= '_' . $formId;
        }

        return $baseKey;
    }

    /**
     * 清理过期的CSRF令牌
     * 
     * @param string $sessionId 会话ID
     */
    public function cleanExpiredTokens(string $sessionId): void
    {
        // Redis会自动清理过期键，这里可以添加额外的清理逻辑
    }

    /**
     * 生成并返回HTML隐藏字段（使用HtmlBuilderHelper）
     * 
     * @param string $sessionId 会话ID
     * @param string $formId 表单ID（可选）
     * @return string HTML代码
     */
    public function getHiddenField(string $sessionId, string $formId = ''): string
    {
        $token = $this->generateToken($sessionId, $formId);

        // 使用HtmlBuilderHelper生成安全的HTML
        $html = $this->htmlBuilder->reset()
            ->input('hidden', 'csrf_token', $token, [
                'id' => 'csrf_token_' . ($formId ?: 'default'),
                'class' => 'csrf-token-field'
            ])
            ->getHtml();

        return $html;
    }

    /**
     * 生成meta标签（用于AJAX请求）
     * 
     * @param string $sessionId 会话ID
     * @return string HTML meta标签
     */
    public function getMetaTag(string $sessionId): string
    {
        $token = $this->generateToken($sessionId, 'meta');

        $html = $this->htmlBuilder->reset()
            ->meta([
                'name' => 'csrf-token',
                'content' => $token
            ])
            ->getHtml();

        return $html;
    }

    /**
     * 生成完整的CSRF保护表单包装器
     * 
     * @param string $sessionId 会话ID
     * @param string $formId 表单ID
     * @param string $content 表单内容
     * @param array $formAttributes 表单属性
     * @return string 完整的表单HTML
     */
    public function getFormWrapper(
        string $sessionId,
        string $formId,
        string $content = '',
        array $formAttributes = []
    ): string {
        $token = $this->generateToken($sessionId, $formId);

        // 确保表单使用POST方法
        if (!isset($formAttributes['method'])) {
            $formAttributes['method'] = 'POST';
        }

        $html = $this->htmlBuilder->reset()
            ->beginTag('form', $formAttributes)
            ->input('hidden', 'csrf_token', $token, [
                'id' => 'csrf_token_' . $formId,
                'class' => 'csrf-token-field'
            ])
            ->raw($content)
            ->endTag('form')
            ->getHtml();

        return $html;
    }

    /**
     * 生成带CSRF令牌的AJAX脚本
     * 
     * @param string $sessionId 会话ID
     * @return string JavaScript代码
     */
    public function getAjaxSetupScript(string $sessionId): string
    {
        $token = $this->generateToken($sessionId, 'ajax');

        $script = <<<JS
<script>
// CSRF Token AJAX Setup
(function() {
    const csrfToken = '{$token}';
    
    // 设置jQuery AJAX默认头
    if (typeof jQuery !== 'undefined') {
        $.ajaxSetup({
            headers: {
                'X-CSRF-Token': csrfToken
            }
        });
    }
    
    // 设置Fetch API默认头
    if (typeof fetch === 'function') {
        const originalFetch = window.fetch;
        window.fetch = function(resource, init) {
            init = init || {};
            init.headers = init.headers || {};
            init.headers['X-CSRF-Token'] = csrfToken;
            return originalFetch(resource, init);
        };
    }
    
    // 暴露令牌给全局作用域
    window.CSRF_TOKEN = csrfToken;
})();
</script>
JS;

        return $script;
    }
}
