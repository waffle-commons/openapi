<?php

declare(strict_types=1);

namespace WaffleTests\Commons\OpenApi\Fixture;

use Waffle\Commons\Contracts\Attribute\Dto;

/**
 * PHP accepts #[Dto] on an enum; it is not a DTO for the serializer, so not a response body here either.
 */
#[Dto]
enum Shade: string
{
    case Dark = 'dark';
}
