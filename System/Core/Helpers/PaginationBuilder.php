<?php

namespace XQPF\Core\Helpers;

/**
 * 分页生成器
 * 基于 HtmlBuilderHelper 构建分页 HTML
 */
class PaginationBuilder
{
    /**
     * @var HtmlBuilderHelper HTML 构建器实例
     */
    protected $htmlBuilder;

    /**
     * @var int 当前页码
     */
    protected $currentPage;

    /**
     * @var int 总页数
     */
    protected $totalPages;

    /**
     * @var int 显示的最大页码链接数量
     */
    protected $maxLinks = 7;

    /**
     * @var string 基础 URL
     */
    protected $baseUrl = '';

    /**
     * @var string 页码参数名
     */
    protected $pageParam = 'page';

    /**
     * @var array 分页配置选项
     */
    protected $options = [
        'wrapper_class' => 'pagination',
        'item_class' => 'page-item',
        'link_class' => 'page-link',
        'active_class' => 'active',
        'disabled_class' => 'disabled',
        'prev_text' => '&laquo;',
        'next_text' => '&raquo;',
        'first_text' => '&laquo;&laquo;',
        'last_text' => '&raquo;&raquo;',
        'show_first_last' => true,
        'show_prev_next' => true,
        'show_numbers' => true,
        'ellipsis_text' => '...',
    ];

    public function __construct(
        HtmlBuilderHelper $htmlBuilder,
        $currentPage = 1,
        $totalPages = 1,
        $baseUrl = ''
    ) {
        $this->htmlBuilder = $htmlBuilder;
        $this->setCurrentPage($currentPage);
        $this->setTotalPages($totalPages);
        $this->setBaseUrl($baseUrl);
        $this->htmlBuilder->reset();  // 初始化时重置
    }

    /**
     * 获取新的HtmlBuilder实例
     * 
     * @return HtmlBuilderHelper
     */
    protected function getNewHtmlBuilder()
    {
        return clone $this->htmlBuilder;
    }

    /**
     * 设置当前页码
     * 
     * @param int $currentPage
     * @return $this
     */
    public function setCurrentPage($currentPage)
    {
        $this->currentPage = max(1, (int)$currentPage);
        return $this;
    }

    /**
     * 设置总页数
     * 
     * @param int $totalPages
     * @return $this
     */
    public function setTotalPages($totalPages)
    {
        $this->totalPages = max(1, (int)$totalPages);
        return $this;
    }

    /**
     * 设置最大页码链接数量
     * 
     * @param int $maxLinks
     * @return $this
     */
    public function setMaxLinks($maxLinks)
    {
        $this->maxLinks = max(5, (int)$maxLinks);
        return $this;
    }

    /**
     * 设置基础 URL
     * 
     * @param string $baseUrl
     * @return $this
     */
    public function setBaseUrl($baseUrl)
    {
        $this->baseUrl = $baseUrl;
        return $this;
    }

    /**
     * 设置页码参数名
     * 
     * @param string $pageParam
     * @return $this
     */
    public function setPageParam($pageParam)
    {
        $this->pageParam = $pageParam;
        return $this;
    }

    /**
     * 设置配置选项
     * 
     * @param array $options
     * @return $this
     */
    public function setOptions($options)
    {
        $this->options = array_merge($this->options, $options);
        return $this;
    }

    /**
     * 生成分页 HTML
     * 
     * @return string
     */
    public function build()
    {
        // 如果只有一页，不显示分页
        if ($this->totalPages <= 1) {
            return '';
        }

        $html = $this->getNewHtmlBuilder();

        // 开始分页容器
        $html->beginTag('nav')
            ->beginTag('ul', [
                'class' => $this->options['wrapper_class']
            ]);

        // 生成第一页链接
        if ($this->options['show_first_last']) {
            $this->addFirstPageItem($html);
        }

        // 生成上一页链接
        if ($this->options['show_prev_next']) {
            $this->addPrevPageItem($html);
        }

        // 生成页码链接
        if ($this->options['show_numbers']) {
            $this->addPageNumberItems($html);
        }

        // 生成下一页链接
        if ($this->options['show_prev_next']) {
            $this->addNextPageItem($html);
        }

        // 生成最后一页链接
        if ($this->options['show_first_last']) {
            $this->addLastPageItem($html);
        }

        // 结束分页容器
        $html->endTag('ul')
            ->endTag('nav');

        return $html->getHtml();
    }

    /**
     * 渲染分页
     */
    public function render()
    {
        echo $this->build();
    }

    /**
     * 生成分页 URL
     * 
     * @param int $page 页码
     * @return string
     */
    protected function generateUrl($page)
    {
        if (empty($this->baseUrl)) {
            return '?' . $this->pageParam . '=' . $page;
        }

        $url = $this->baseUrl;

        // 检查 URL 中是否已有查询参数
        $separator = strpos($url, '?') === false ? '?' : '&';

        // 如果有 page 参数，替换它；否则添加它
        if (strpos($url, $this->pageParam . '=') !== false) {
            $url = preg_replace(
                '/([&?])' . preg_quote($this->pageParam, '/') . '=\d+/',
                '$1' . $this->pageParam . '=' . $page,
                $url
            );
        } else {
            $url .= $separator . $this->pageParam . '=' . $page;
        }

        return $url;
    }

    /**
     * 添加第一页链接项
     * 
     * @param HtmlBuilderHelper $html
     */
    protected function addFirstPageItem($html)
    {
        $itemClass = $this->options['item_class'];
        $linkClass = $this->options['link_class'];
        $disabledClass = $this->options['disabled_class'];

        $isDisabled = $this->currentPage <= 1;

        $html->beginTag('li', [
            'class' => $itemClass . ($isDisabled ? ' ' . $disabledClass : '')
        ]);

        if ($isDisabled) {
            $html->beginTag('span', ['class' => $linkClass])
                ->raw($this->options['first_text'])
                ->endTag('span');
        } else {
            $html->beginTag('a', [
                'class' => $linkClass,
                'href' => $this->generateUrl(1)
            ])
                ->raw($this->options['first_text'])
                ->endTag('a');
        }

        $html->endTag('li');
    }

    /**
     * 添加上一页链接项
     * 
     * @param HtmlBuilderHelper $html
     */
    protected function addPrevPageItem($html)
    {
        $itemClass = $this->options['item_class'];
        $linkClass = $this->options['link_class'];
        $disabledClass = $this->options['disabled_class'];

        $prevPage = $this->currentPage - 1;
        $isDisabled = $prevPage < 1;

        $html->beginTag('li', [
            'class' => $itemClass . ($isDisabled ? ' ' . $disabledClass : '')
        ]);

        if ($isDisabled) {
            $html->beginTag('span', ['class' => $linkClass])
                ->raw($this->options['prev_text'])
                ->endTag('span');
        } else {
            $html->beginTag('a', [
                'class' => $linkClass,
                'href' => $this->generateUrl($prevPage)
            ])
                ->raw($this->options['prev_text'])
                ->endTag('a');
        }

        $html->endTag('li');
    }

    /**
     * 添加页码链接项
     * 
     * @param HtmlBuilderHelper $html
     */
    protected function addPageNumberItems($html)
    {
        $itemClass = $this->options['item_class'];
        $linkClass = $this->options['link_class'];
        $activeClass = $this->options['active_class'];

        // 计算显示的页码范围
        $start = 1;
        $end = $this->totalPages;

        if ($this->totalPages > $this->maxLinks) {
            $half = floor($this->maxLinks / 2);
            $start = max(1, $this->currentPage - $half);
            $end = min($this->totalPages, $start + $this->maxLinks - 1);

            // 调整起始位置
            if ($end - $start + 1 < $this->maxLinks) {
                $start = max(1, $end - $this->maxLinks + 1);
            }
        }

        // 添加省略号
        if ($start > 1) {
            $html->beginTag('li', ['class' => $itemClass . ' ' . $this->options['disabled_class']])
                ->beginTag('span', ['class' => $linkClass])
                ->raw($this->options['ellipsis_text'])
                ->endTag('span')
                ->endTag('li');
        }

        // 添加页码链接
        for ($page = $start; $page <= $end; $page++) {
            $isActive = $page == $this->currentPage;

            $html->beginTag('li', [
                'class' => $itemClass . ($isActive ? ' ' . $activeClass : '')
            ]);

            if ($isActive) {
                $html->beginTag('span', ['class' => $linkClass])
                    ->text($page)
                    ->endTag('span');
            } else {
                $html->beginTag('a', [
                    'class' => $linkClass,
                    'href' => $this->generateUrl($page)
                ])
                    ->text($page)
                    ->endTag('a');
            }

            $html->endTag('li');
        }

        // 添加省略号
        if ($end < $this->totalPages) {
            $html->beginTag('li', ['class' => $itemClass . ' ' . $this->options['disabled_class']])
                ->beginTag('span', ['class' => $linkClass])
                ->raw($this->options['ellipsis_text'])
                ->endTag('span')
                ->endTag('li');
        }
    }

    /**
     * 添加下一页链接项
     * 
     * @param HtmlBuilderHelper $html
     */
    protected function addNextPageItem($html)
    {
        $itemClass = $this->options['item_class'];
        $linkClass = $this->options['link_class'];
        $disabledClass = $this->options['disabled_class'];

        $nextPage = $this->currentPage + 1;
        $isDisabled = $nextPage > $this->totalPages;

        $html->beginTag('li', [
            'class' => $itemClass . ($isDisabled ? ' ' . $disabledClass : '')
        ]);

        if ($isDisabled) {
            $html->beginTag('span', ['class' => $linkClass])
                ->raw($this->options['next_text'])
                ->endTag('span');
        } else {
            $html->beginTag('a', [
                'class' => $linkClass,
                'href' => $this->generateUrl($nextPage)
            ])
                ->raw($this->options['next_text'])
                ->endTag('a');
        }

        $html->endTag('li');
    }

    /**
     * 添加最后一页链接项
     * 
     * @param HtmlBuilderHelper $html
     */
    protected function addLastPageItem($html)
    {
        $itemClass = $this->options['item_class'];
        $linkClass = $this->options['link_class'];
        $disabledClass = $this->options['disabled_class'];

        $isDisabled = $this->currentPage >= $this->totalPages;

        $html->beginTag('li', [
            'class' => $itemClass . ($isDisabled ? ' ' . $disabledClass : '')
        ]);

        if ($isDisabled) {
            $html->beginTag('span', ['class' => $linkClass])
                ->raw($this->options['last_text'])
                ->endTag('span');
        } else {
            $html->beginTag('a', [
                'class' => $linkClass,
                'href' => $this->generateUrl($this->totalPages)
            ])
                ->raw($this->options['last_text'])
                ->endTag('a');
        }

        $html->endTag('li');
    }

    /**
     * 获取分页信息的 HTML（当前页/总页数）
     * 
     * @return string
     */
    public function buildInfo()
    {
        $html = $this->getNewHtmlBuilder();

        $html->beginTag('div', ['class' => 'pagination-info'])
            ->text("第 {$this->currentPage} 页 / 共 {$this->totalPages} 页")
            ->endTag('div');

        return $html->getHtml();
    }

    /**
     * 获取跳转表单的 HTML
     * 
     * @return string
     */
    public function buildJumpForm()
    {
        $html = $this->htmlBuilder;

        $html->beginTag('form', [
            'class' => 'pagination-jump-form',
            'method' => 'get',
        ]);

        // 复制当前 URL 的所有参数（除了 page）
        if (!empty($this->baseUrl)) {
            $urlParts = parse_url($this->baseUrl);
            if (isset($urlParts['query'])) {
                parse_str($urlParts['query'], $queryParams);
                foreach ($queryParams as $key => $value) {
                    if ($key !== $this->pageParam) {
                        $html->beginTag('input', [
                            'type' => 'hidden',
                            'name' => $key,
                            'value' => $value
                        ], true);
                    }
                }
            }
        }

        $html->text('跳转到')
            ->beginTag('input', [
                'type' => 'number',
                'name' => $this->pageParam,
                'value' => $this->currentPage,
                'min' => 1,
                'max' => $this->totalPages,
                'style' => 'width: 60px; margin: 0 5px;'
            ], true)
            ->text('页')
            ->beginTag('button', [
                'type' => 'submit',
                'class' => 'btn btn-primary btn-sm',
                'style' => 'margin-left: 5px;'
            ])
            ->text('跳转')
            ->endTag('button')
            ->endTag('form');

        return $html->getHtml();
    }

    /**
     * 快速生成完整分页（包含分页导航、信息和跳转）
     * 
     * @return string
     */
    public function buildFull()
    {
        $html = $this->getNewHtmlBuilder();

        $html->beginTag('div', ['class' => 'pagination-container'])
            ->raw($this->build())  // 这里会使用原始的htmlBuilder
            ->beginTag('div', ['class' => 'pagination-extra'])
            ->raw($this->buildInfo())  // 使用独立构建器
            ->raw($this->buildJumpForm())  // 使用独立构建器
            ->endTag('div')
            ->endTag('div');

        return $html->getHtml();
    }
}
