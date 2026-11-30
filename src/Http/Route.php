<?php

declare(strict_types=1);

namespace App\Http;

#[\Attribute(\Attribute::TARGET_METHOD | \Attribute::IS_REPEATABLE)]
final class Route
{
    public function __construct(
        public string $path,
        public string $method = 'GET',
        public string $access = 'public',
    ) {
    }
}
