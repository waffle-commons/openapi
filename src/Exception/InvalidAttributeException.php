<?php

declare(strict_types=1);

namespace Waffle\Commons\OpenApi\Exception;

use InvalidArgumentException;
use Waffle\Commons\Contracts\Exception\WaffleExceptionInterface;

/**
 * An `#[OA\*]` attribute the document cannot carry: a status that is not an HTTP
 * status, or a body type that is not a `#[Dto]` class. Raised at build time by
 * `openapi:generate`, never on a request. It carries the framework's root marker (§10.5, B12).
 */
final class InvalidAttributeException extends InvalidArgumentException implements WaffleExceptionInterface {}
