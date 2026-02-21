<?php

namespace XQPF\Core\Helpers;

/**
 * HTML 生成辅助类
 * 
 * 提供安全的 HTML 生成方法，支持链式调用
 */
class HtmlBuilderHelper
{
    /**
     * @var string 当前生成的 HTML 内容
     */
    protected $html = '';

    /**
     * @var bool 是否格式化输出
     */
    protected $formatOutput = false;

    /**
     * @var int 当前缩进级别
     */
    protected int $indentLevel = 0 {
        set => $value < 0 ? 0 : $value;
    }

    /**
     * @var string 缩进字符串
     */
    protected $indentString = '    '; // 4个空格

    /**
     * @var bool 是否在标签内部
     */
    protected $insideTag = false;

    /**
     * 构造函数
     * 
     * @param bool $formatOutput 是否格式化输出
     */
    public function __construct(bool $formatOutput = false)
    {
        $this->formatOutput = $formatOutput;
    }

    /**
     * 设置是否格式化输出
     * 
     * @param bool $formatOutput 是否格式化输出
     * @return $this
     */
    public function setFormatOutput(bool $formatOutput)
    {
        $this->formatOutput = $formatOutput;
        return $this;
    }

    /**
     * 设置缩进字符串
     * 
     * @param string $indentString 缩进字符串
     * @return $this
     */
    public function setIndentString(string $indentString)
    {
        $this->indentString = $indentString;
        return $this;
    }

    /**
     * 添加缩进
     */
    protected function addIndent()
    {
        if ($this->formatOutput) {
            $this->html .= str_repeat($this->indentString, $this->indentLevel);
        }
    }

    /**
     * 添加换行（如果需要）
     */
    protected function addNewLineIfNeeded()
    {
        if ($this->formatOutput && !$this->insideTag) {
            $this->html .= "\n";
        }
    }

    /**
     * 开始构建 HTML 文档
     * 
     * @param string $doctype 文档类型
     * @return $this
     */
    public function startDocument(string $doctype = '<!DOCTYPE html>')
    {
        $this->html = $doctype;
        $this->addNewLineIfNeeded();
        return $this;
    }

    /**
     * 开始 HTML 标签
     * 
     * @param string $tag 标签名
     * @param array $attributes 属性数组
     * @param bool $selfClosing 是否自闭合
     * @return $this
     */
    public function beginTag(string $tag, array $attributes = [], bool $selfClosing = false)
    {
        $this->addIndent();
        $this->html .= '<' . $tag . $this->buildAttributes($attributes);

        if ($selfClosing) {
            $this->html .= ' />';
            $this->addNewLineIfNeeded();
        } else {
            $this->html .= '>';
            $this->insideTag = false;

            // 非自闭合标签增加缩进
            if ($this->formatOutput) {
                $this->indentLevel++;
                $this->addNewLineIfNeeded();
            }
        }

        return $this;
    }

    /**
     * 结束 HTML 标签
     * 
     * @param string $tag 标签名
     * @return $this
     */
    public function endTag(string $tag)
    {
        if ($this->formatOutput) {
            $this->indentLevel--;
            $this->addIndent();
        }

        $this->html .= '</' . $tag . '>';
        $this->addNewLineIfNeeded();
        $this->insideTag = false;

        return $this;
    }

    /**
     * 添加完整标签（包含内容）
     * 
     * @param string $tag 标签名
     * @param string $content 内容
     * @param array $attributes 属性数组
     * @return $this
     */
    public function tag(string $tag, string $content = '', array $attributes = [])
    {
        $this->addIndent();
        $this->html .= '<' . $tag . $this->buildAttributes($attributes) . '>';

        if ($content !== '') {
            if ($this->formatOutput && strlen($content) > 60) {
                // 长内容换行
                $this->html .= "\n";
                $this->indentLevel++;
                $this->addIndent();
                $this->html .= htmlspecialchars($content, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                $this->indentLevel--;
                $this->addNewLineIfNeeded();
                $this->addIndent();
            } else {
                $this->html .= htmlspecialchars($content, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            }
        }

        $this->html .= '</' . $tag . '>';
        $this->addNewLineIfNeeded();
        $this->insideTag = false;

        return $this;
    }

    /**
     * 添加文本内容（自动转义）
     * 
     * @param string $text 文本内容
     * @return $this
     */
    public function text(string $text)
    {
        if ($this->formatOutput) {
            // 格式化模式下，如果文本很长，可以考虑换行
            if (strlen($text) > 100) {
                $lines = wordwrap($text, 80, "\n", true);
                $lines = explode("\n", $lines);
                foreach ($lines as $line) {
                    $this->addIndent();
                    $this->html .= htmlspecialchars($line, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                    $this->addNewLineIfNeeded();
                }
            } else {
                $this->addIndent();
                $this->html .= htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                $this->addNewLineIfNeeded();
            }
        } else {
            $this->html .= htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        }

        $this->insideTag = false;
        return $this;
    }

    /**
     * 添加原始 HTML（不转义）
     * 
     * @param string $html HTML 内容
     * @return $this
     */
    public function raw(string $html)
    {
        if ($this->formatOutput) {
            // 尝试保持原始 HTML 的格式
            $this->addIndent();
        }

        $this->html .= $html;
        $this->addNewLineIfNeeded();
        $this->insideTag = false;

        return $this;
    }

    /**
     * 添加换行
     * 
     * @param int $count 换行数量
     * @return $this
     */
    public function newLine(int $count = 1)
    {
        $this->html .= str_repeat("<br>", $count);
        $this->addNewLineIfNeeded();
        $this->insideTag = false;
        return $this;
    }

    /**
     * 构建属性字符串
     * 
     * @param array $attributes 属性数组
     * @return string
     */
    protected function buildAttributes(array $attributes)
    {
        if (empty($attributes)) {
            return '';
        }

        $result = '';
        $attributeCount = 0;

        foreach ($attributes as $name => $value) {
            if ($value === null || $value === false) {
                continue;
            }

            if ($value === true) {
                $result .= ' ' . $name;
            } else {
                $result .= ' ' . $name . '="' . htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"';
            }

            $attributeCount++;
        }

        // 如果属性很多且启用了格式化，可以换行显示属性
        if ($this->formatOutput && $attributeCount > 3) {
            $result = "\n" . str_repeat($this->indentString, $this->indentLevel + 1) .
                ltrim(str_replace(' ', "\n" . str_repeat($this->indentString, $this->indentLevel + 1), $result));
            $this->insideTag = true;
        }

        return $result;
    }

    /**
     * 获取生成的 HTML
     * 
     * @return string
     */
    public function getHtml(): string
    {
        // 清理多余的空行
        if ($this->formatOutput) {
            return rtrim($this->html);
        }
        return $this->html;
    }

    /**
     * 清空当前 HTML 内容
     * 
     * @return $this
     */
    public function reset()
    {
        $this->html = '';
        $this->indentLevel = 0;
        $this->insideTag = false;
        return $this;
    }

    /**
     * 输出 HTML
     */
    public function render()
    {
        echo $this->getHtml();
    }

    /******************** 常用快捷方法 ********************/

    /**
     * 生成链接
     * 
     * @param string $url 链接地址
     * @param string $text 链接文本
     * @param array $attributes 额外属性
     * @return $this
     */
    public function link(string $url, string $text, array $attributes = [])
    {
        $attributes['href'] = $url;
        return $this->tag('a', $text, $attributes);
    }

    /**
     * 生成图片
     * 
     * @param string $src 图片地址
     * @param string $alt 替代文本
     * @param array $attributes 额外属性
     * @return $this
     */
    public function image(string $src, string $alt = '', array $attributes = [])
    {
        $attributes['src'] = $src;
        $attributes['alt'] = $alt;
        return $this->beginTag('img', $attributes, true);
    }

    /**
     * 生成表单
     * 
     * @param string $action 表单提交地址
     * @param string $method 提交方法
     * @param array $attributes 额外属性
     * @return $this
     */
    public function beginForm($action = '', $method = 'post', $attributes = [])
    {
        $attributes['action'] = $action;
        $attributes['method'] = $method;
        return $this->beginTag('form', $attributes);
    }

    /**
     * 结束表单
     * 
     * @return $this
     */
    public function endForm()
    {
        return $this->endTag('form');
    }

    /**
     * 生成输入框
     * 
     * @param string $type 输入类型
     * @param string $name 名称
     * @param string $value 值
     * @param array $attributes 额外属性
     * @return $this
     */
    public function input($type, $name, $value = '', $attributes = [])
    {
        $attributes['type'] = $type;
        $attributes['name'] = $name;
        $attributes['value'] = $value;
        return $this->beginTag('input', $attributes, true);
    }

    public function meta($attributes)
    {
        return $this->beginTag('meta', $attributes, true);
    }

    public function stylesheet($url, $attributes = [])
    {
        $attributes['href'] = $url;
        $attributes['rel'] = 'stylesheet';
        return $this->beginTag('link', $attributes, true);
    }

    public function script($src, $attributes = [])
    {
        $attributes['src'] = $src;
        $this->beginTag('script', $attributes, false);
        return $this->endTag('script');
    }

    /**
     * 静态方法创建实例
     * 
     * @param bool $formatOutput 是否格式化输出
     * @return self
     */
    public static function create(bool $formatOutput = false)
    {
        return new self($formatOutput);
    }

    public function __clone()
    {
        $this->reset();
    }

    public function __call(string $name, array $arguments)
    {
        // 如果第一个参数是闭包，实现嵌套
        if (isset($arguments[0]) && $arguments[0] instanceof \Closure) {
            $this->beginTag($name, $arguments[1] ?? []);
            $arguments[0]($this);
            return $this->endTag($name);
        }

        // 否则就是普通的标签生成
        return $this->tag($name, (string)($arguments[0] ?? ''), (array)($arguments[1] ?? []));
    }
}
