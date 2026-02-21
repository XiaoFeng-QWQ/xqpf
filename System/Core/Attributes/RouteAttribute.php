<?php

namespace XQPF\Core\Attributes;

use Attribute;

#[Attribute(Attribute::TARGET_METHOD | Attribute::IS_REPEATABLE)]
class RouteAttribute
{
    public function __construct(
        public string $path,
        public string $method = 'GET'
    ) {}
}
