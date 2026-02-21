<!DOCTYPE html>
<html lang="zh-CN" class="mdui-theme-auto">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title ?? 'XQPF - 轻量级PHP快速启动框架') ?></title>
    <link rel="stylesheet" href="https://unpkg.com/mdui@2/mdui.css">
    <script src="https://unpkg.com/mdui@2/mdui.global.js"></script>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet" />
    <meta name="description" content="XQPF是基于PHP 8.5+的现代化轻量级PHP框架，支持流式管道符、注解路由、闭包嵌套。让业务代码像艺术品一样优雅流动。">
    <meta name="keywords" content="PHP框架,PHP 8.5,轻量级框架,注解路由,流式编程,XQPF,快速开发,小枫_QWQ">
    <meta name="author" content="小枫_QWQ">
    <meta name="robots" content="index, follow">
    <meta property="og:title" content="XQPF - 轻量级PHP快速启动框架">
    <meta property="og:description" content="基于PHP 8.5+构建，原生支持流式管道符与闭包嵌套。让你的业务代码像艺术品一样优雅流动。">
    <meta property="og:type" content="website">
    <meta property="og:url" content="https://xqpf.xfcode.top">
    <meta property="og:site_name" content="XQPF Framework">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="XQPF - 轻量级PHP快速启动框架">
    <meta name="twitter:description" content="基于PHP 8.5+构建，原生支持流式管道符与闭包嵌套。">
    <meta name="application-name" content="XQPF">
    <meta name="generator" content="XQPF Framework">
    <link rel="canonical" href="https://xqpf.xfcode.top">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;

        }

        body {
            font-family: Roboto, Noto Sans SC, PingFang SC, Lantinghei SC, Microsoft Yahei, Hiragino Sans GB, "Microsoft Sans Serif", WenQuanYi Micro Hei, sans-serif;
            color: var(--mdui-color-on-background);
            transition: background-color 0.3s, color 0.3s;
            color: rgb(var(--mdui-color-on-surface-variant));
        }

        .hero-section {
            padding: 120px 20px 80px;
            text-align: center;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .hero-title {
            font-size: 4rem;
            font-weight: 900;
            letter-spacing: 2px;
            margin-bottom: 10px;
        }

        .hero-subtitle {
            font-size: clamp(1rem, 4vw, 1.3rem);
            opacity: 0.9;
            max-width: 700px;
            margin-bottom: 40px;
            line-height: 1.8;
        }

        .hero-subtitle code {
            background: rgba(var(--mdui-color-primary-rgb), 0.1);
            padding: 0.2em 0.4em;
            border-radius: 4px;
            font-family: 'Fira Code', 'Consolas', monospace;
            font-size: 0.9em;
        }

        .hero-actions {
            display: flex;
            gap: 16px;
            flex-wrap: wrap;
            justify-content: center;
            animation: fadeInUp 0.8s ease-out 0.4s both;
        }

        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 24px;
            padding: 40px 20px;
            max-width: 1200px;
            margin: 0 auto;
        }

        .feature-card {
            padding: 28px 24px;
            border-radius: 20px;
            background: var(--mdui-color-surface-container);
            border: 1px solid var(--mdui-color-outline-variant);
            transition: transform 0.3s, box-shadow 0.3s, border-color 0.3s;
            height: 100%;
            display: flex;
            flex-direction: column;
        }

        .feature-card h3 {
            font-size: 1.3rem;
            font-weight: 600;
            margin-bottom: 12px;
        }

        .feature-card p {
            opacity: 0.8;
            line-height: 1.6;
            flex: 1;
        }

        .code-section {
            max-width: 1000px;
            margin: 60px auto;
            padding: 0 20px;
        }

        .code-section h2 {
            text-align: center;
            margin-bottom: 32px;
            font-weight: 700;
            font-size: 2rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
        }

        .code-card {
            background: #1e1e1e;
            color: #d4d4d4;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: var(--mdui-elevation-level3);
        }

        .code-header {
            background: #2d2d2d;
            padding: 12px 16px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #404040;
        }

        .code-title {
            font-family: 'Fira Code', 'Consolas', monospace;
            font-size: 0.9rem;
            color: #9cdcfe;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .code-dots {
            display: flex;
            gap: 8px;
        }

        .code-dot {
            width: 12px;
            height: 12px;
            border-radius: 50%;
        }

        .code-dot.red {
            background: #ff5f56;
        }

        .code-dot.yellow {
            background: #ffbd2e;
        }

        .code-dot.green {
            background: #27c93f;
        }

        .code-content {
            padding: 24px;
            font-family: 'Fira Code', 'Consolas', monospace;
            font-size: 0.9rem;
            line-height: 1.6;
            overflow-x: auto;
        }

        .code-content pre {
            margin: 0;
            white-space: pre-wrap;
            word-break: break-word;
            font-family: Menlo, Consolas, Monaco, Liberation Mono, Lucida Console, ui-monospace;
        }

        .code-content .keyword {
            color: #569cd6;
        }

        .code-content .function {
            color: #dcdcaa;
        }

        .code-content .string {
            color: #ce9178;
        }

        .code-content .comment {
            color: #6a9955;
        }

        .code-content .type {
            color: #4ec9b0;
        }

        .code-content .number {
            color: #b5cea8;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            max-width: 1000px;
            margin: 60px auto;
            padding: 0 20px;
        }

        .stat-card {
            background: var(--mdui-color-surface-container-low);
            padding: 24px;
            border-radius: 16px;
            text-align: center;
            border: 1px solid var(--mdui-color-outline-variant);
        }

        .stat-value {
            font-size: 2.5rem;
            font-weight: 700;
            color: rgb(var(--mdui-color-primary-rgb));
            line-height: 1.2;
            margin-bottom: 8px;
        }

        .stat-label {
            font-size: 1rem;
            opacity: 0.8;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .footer {
            text-align: center;
            padding: 40px 20px;
            opacity: 0.7;
            border-top: 1px solid var(--mdui-color-outline-variant);
            margin-top: 40px;
        }

        .footer-info {
            display: flex;
            justify-content: center;
            gap: 20px;
            flex-wrap: wrap;
            margin-top: 10px;
            font-size: 0.9rem;
        }

        .footer-info span {
            display: flex;
            align-items: center;
            gap: 4px;
        }

        mdui-fab {
            position: fixed;
            bottom: 24px;
            right: 24px;
            z-index: 1000;
        }

        .divider[data-v-fb181d03] {
            position: relative;
            width: calc(100% - 1rem);
            height: 8px;
            margin-left: auto;
            margin-right: auto
        }

        @media (max-width: 600px) {
            .hero-section {
                padding: 80px 16px 40px;
            }

            .features-grid {
                padding: 20px 16px;
            }

            .stat-value {
                font-size: 2rem;
            }
        }
    </style>
</head>

<body>
    <mdui-layout>
        <mdui-layout-main>
            <div class="hero-section mdui-prose">
                <div class="hero-title">XQPF</div>
                <div class="hero-subtitle">
                    告别历史包袱。基于 <code>PHP <?= PHP_VERSION ?></code> 构建，<br>
                    原生支持流式管道符与闭包嵌套。让你的业务代码像艺术品一样优雅流动。
                </div>
                <div class="hero-actions">
                    <mdui-button
                        variant="filled"
                        icon="rocket_launch"
                        onclick="window.open('https://github.com/xiaofengqwq/xqpf', '_blank')">
                        开始使用
                    </mdui-button>
                    <mdui-button
                        variant="outlined"
                        icon="code"
                        onclick="window.open('https://xiaofengqwq.com', '_blank')">
                        作者主页
                    </mdui-button>
                    <mdui-button
                        variant="outlined"
                        icon="description"
                        onclick="document.getElementById('code-section').scrollIntoView({behavior: 'smooth'})">
                        查看示例
                    </mdui-button>
                </div>
            </div>

            <div class="features-grid mdui-prose">
                <mdui-card variant="filled" class="feature-card">
                    <h3>强制 PHP 8.5+ 引擎</h3>
                    <p>全面拥抱新时代。享受无括号 <code>new</code>、属性钩子、联合类型与匹配表达式带来的极致编码快感。</p>
                </mdui-card>

                <mdui-card variant="filled" class="feature-card">
                    <h3>流式函数美学</h3>
                    <p>利用8.5 <code>|></code> 管道数据流与闭包响应模型。消灭无意义的中间变量，让代码的阅读顺序与执行顺序完美统一。</p>
                </mdui-card>

                <mdui-card variant="filled" class="feature-card">
                    <h3>注解路由 (Attributes)</h3>
                    <p>忘掉繁琐的路由配置文件吧。直接在控制器方法上方打上 <code>#[Route]</code> 注解，框架会自动完成精准映射。</p>
                </mdui-card>

                <mdui-card variant="filled" class="feature-card">
                    <h3>工业级探针与防御</h3>
                    <p>内置 QueryAnalyzer 慢查询分析与 WebSecurity 防御矩阵。即便是旧代码，也能在保护伞下安全运行。</p>
                </mdui-card>

                <mdui-card variant="filled" class="feature-card">
                    <h3>多驱动缓存</h3>
                    <p>支持 File/Redis 双驱动缓存，自动过期清理，序列化支持，让你的应用飞起来。</p>
                </mdui-card>

                <mdui-card variant="filled" class="feature-card">
                    <h3>CLI 工具集</h3>
                    <p>内置命令行工具，支持自定义命令、参数传递、自动帮助生成，运维开发两不误。</p>
                </mdui-card>
            </div>

            <div id="code-section" class="code-section mdui-prose">
                <h2>
                    <mdui-icon name="auto_awesome"></mdui-icon>
                    优雅的控制器开发
                </h2>

                <div class="code-card">
                    <div class="code-header">
                        <div class="code-title">
                            <mdui-icon name="code" size="18px"></mdui-icon>
                            App\Controller\HomeController.php
                        </div>
                        <div class="code-dots">
                            <span class="code-dot red"></span>
                            <span class="code-dot yellow"></span>
                            <span class="code-dot green"></span>
                        </div>
                    </div>
                    <div class="code-content">
                        <pre><span class="keyword">&lt;?php</span>

<span class="keyword">namespace</span> <span class="type">App\Controller</span>;

<span class="keyword">use</span> <span class="type">XQPF\Core\Attributes\RouteAttribute</span>;

<span class="keyword">class</span> <span class="type">HomeController</span> <span class="keyword">extends</span> <span class="type">BaseController</span>
{
    <span class="comment">/**
     * 首页控制器
     * 支持多路由绑定
     */</span>
    <span class="keyword">#[</span><span class="type">RouteAttribute</span>(<span class="string">'/'</span>)<span class="keyword">]</span>
    <span class="keyword">#[</span><span class="type">RouteAttribute</span>(<span class="string">''</span>)<span class="keyword">]</span>
    <span class="keyword">#[</span><span class="type">RouteAttribute</span>(<span class="string">'/home'</span>)<span class="keyword">]</span>
    <span class="keyword">public function</span> <span class="function">index</span>()
    {
        <span class="comment">// 获取站点配置</span>
        $siteInfo = <span class="type">AppConfig</span>::<span class="function">getSiteInfo</span>();
        
        <span class="comment">// 获取缓存配置</span>
        $cacheConfig = <span class="type">AppConfig</span>::<span class="function">getCacheConfig</span>();
        
        <span class="comment">// 渲染视图</span>
        <span class="variable">$this</span>-><span class="function">loadView</span>(<span class="string">'/index'</span>, [
            <span class="string">'title'</span> => <span class="string">'hello XQPF！'</span>,
            <span class="string">'siteName'</span> => $siteInfo[<span class="string">'name'</span>],
            <span class="string">'cacheEnabled'</span> => $cacheConfig[<span class="string">'enabled'</span>],
            <span class="string">'currentTime'</span> => <span class="function">date</span>(<span class="string">'Y-m-d H:i:s'</span>)
        ]);
    }
    
    <span class="comment">/**
     * API示例控制器
     */</span>
    <span class="keyword">#[</span><span class="type">RouteAttribute</span>(<span class="string">'/api/info'</span>, <span class="string">'GET'</span>)<span class="keyword">]</span>
    <span class="keyword">public function</span> <span class="function">apiInfo</span>()
    {
        <span class="variable">$data</span> = [
            <span class="string">'framework'</span> => <span class="string">'XQPF'</span>,
            <span class="string">'version'</span> => FRAMEWORK_VERSION,
            <span class="string">'php_version'</span> => <span class="type">PHP_VERSION</span>,
            <span class="string">'timestamp'</span> => <span class="function">time</span>()
        ];
        
        <span class="comment">// 调用框架辅助类jsonResponse处理响应</span>
        <span class="type">XQPF\Core\Helpers\Helpers</span>::<span class="function">jsonResponse</span>(200, <span class="string">'success'</span>, $data);
    }
}</pre>
                    </div>
                </div>

                <p style="text-align: center; margin-top: 16px; opacity: 0.7; font-size: 0.9rem;">
                    通过原生 PHP 8 Attributes 实现声明式路由，支持多路径绑定与视图数据快速注入。
                </p>
            </div>

            <div class="divider" data-v-fb181d03=""><svg aria-hidden="true" width="100%" height="8" fill="none" xmlns="http://www.w3.org/2000/svg" data-v-fb181d03="">
                    <pattern id="a" width="91" height="8" patternUnits="userSpaceOnUse" data-v-fb181d03="">
                        <g clip-path="url(#clip0_2426_11367)" data-v-fb181d03="">
                            <path d="M114 4c-5.067 4.667-10.133 4.667-15.2 0S88.667-.667 83.6 4 73.467 8.667 68.4 4 58.267-.667 53.2 4 43.067 8.667 38 4 27.867-.667 22.8 4 12.667 8.667 7.6 4-2.533-.667-7.6 4s-10.133 4.667-15.2 0S-32.933-.667-38 4s-10.133 4.667-15.2 0-10.133-4.667-15.2 0-10.133 4.667-15.2 0-10.133-4.667-15.2 0-10.133 4.667-15.2 0-10.133-4.667-15.2 0-10.133 4.667-15.2 0-10.133-4.667-15.2 0-10.133 4.667-15.2 0-10.133-4.667-15.2 0-10.133 4.667-15.2 0-10.133-4.667-15.2 0-10.133 4.667-15.2 0-10.133-4.667-15.2 0-10.133 4.667-15.2 0-10.133-4.667-15.2 0-10.133 4.667-15.2 0-10.133-4.667-15.2 0-10.133 4.667-15.2 0-10.133-4.667-15.2 0-10.133 4.667-15.2 0-10.133-4.667-15.2 0-10.133 4.667-15.2 0-10.133-4.667-15.2 0-10.133 4.667-15.2 0" stroke="#E1E3E1" stroke-linecap="square" data-v-fb181d03=""></path>
                        </g>
                    </pattern>
                    <rect width="100%" height="100%" fill="url(#a)" data-v-fb181d03=""></rect>
                </svg></div>

            <div class="footer">
                <div style="margin-bottom: 16px;">
                    <img src="https://img.shields.io/badge/PHP-<?= PHP_VERSION ?>-777BB4?style=flat&logo=php" alt="PHP Version">
                    <img src="https://img.shields.io/badge/XQPF-<?= FRAMEWORK_VERSION ?>-0078D4?style=flat" alt="XQPF Version">
                    <img src="https://img.shields.io/badge/License-Apache%202.0-blue" alt="License">
                </div>
            </div>
        </mdui-layout-main>
    </mdui-layout>

    <mdui-fab icon="light_mode" id="theme-toggle"></mdui-fab>

    <script>
        const toggleBtn = document.getElementById('theme-toggle');
        const html = document.documentElement;

        if (window.matchMedia('(prefers-color-scheme: dark)').matches) {
            html.classList.add('mdui-theme-dark');
            toggleBtn.setAttribute('icon', 'dark_mode');
        }

        toggleBtn.addEventListener('click', () => {
            if (html.classList.contains('mdui-theme-dark')) {
                html.classList.remove('mdui-theme-dark');
                html.classList.add('mdui-theme-light');
                toggleBtn.setAttribute('icon', 'light_mode');
                localStorage.setItem('theme', 'light');
            } else {
                html.classList.remove('mdui-theme-light');
                html.classList.add('mdui-theme-dark');
                toggleBtn.setAttribute('icon', 'dark_mode');
                localStorage.setItem('theme', 'dark');
            }
        });

        const savedTheme = localStorage.getItem('theme');
        if (savedTheme === 'dark') {
            html.classList.remove('mdui-theme-light');
            html.classList.add('mdui-theme-dark');
            toggleBtn.setAttribute('icon', 'dark_mode');
        } else if (savedTheme === 'light') {
            html.classList.remove('mdui-theme-dark');
            html.classList.add('mdui-theme-light');
            toggleBtn.setAttribute('icon', 'light_mode');
        }

        window.addEventListener('load', () => {
            const loadTime = (performance.now() / 1000).toFixed(2);
            document.getElementById('load-time').textContent = loadTime + 's';
        });

        document.getElementById('demo-form')?.addEventListener('submit', (e) => {
            e.preventDefault();
            const formData = new FormData(e.target);
            const data = Object.fromEntries(formData.entries());

            mdui.dialog({
                headline: '表单数据',
                content: `<pre>${JSON.stringify(data, null, 2)}</pre>`,
                actions: [{
                    text: '确定',
                    onClick: (inst) => inst.close()
                }]
            });
        });

        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function(e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth'
                    });
                }
            });
        });
    </script>
</body>

</html>