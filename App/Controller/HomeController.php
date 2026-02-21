<?php

namespace App\Controller;

use XQPF\Core\Attributes\RouteAttribute;

class HomeController extends BaseController
{
    #[RouteAttribute('/')]
    #[RouteAttribute('')]
    public function index()
    {
        $this->loadView('/index', [
            'title' => 'hello XQPF！',
        ]);
    }
}
