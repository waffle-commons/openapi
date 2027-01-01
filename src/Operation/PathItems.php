<?php

declare(strict_types=1);

namespace Waffle\Commons\OpenApi\Operation;

use function array_key_exists;
use function strtolower;

/**
 * The operation ids of a document and the order of each path's operations.
 *
 * @internal Used by {@see \Waffle\Commons\OpenApi\OpenApiGenerator}.
 */
final readonly class PathItems
{
    /** The operations an OpenAPI 3.1 path item holds, in their document order. */
    public const array OPERATIONS = ['GET', 'PUT', 'POST', 'DELETE', 'OPTIONS', 'HEAD', 'PATCH', 'TRACE'];

    /**
     * The route's name, suffixed with the method when the route serves several,
     * then with a number until it is unique in the document.
     *
     * @param array<string, true> $taken
     */
    public static function operationId(string $routeName, string $method, bool $several, array $taken): string
    {
        $base = $several ? $routeName . '_' . strtolower($method) : $routeName;
        $candidate = $base;
        for ($suffix = 2; array_key_exists($candidate, $taken); $suffix++) {
            $candidate = $base . '_' . $suffix;
        }

        return $candidate;
    }

    /**
     * Orders each path's operations as OpenAPI lists them and names them in
     * lowercase.
     *
     * @param array<string, array<string, array>> $paths
     *
     * @return array<string, array<string, array>>
     */
    public static function ordered(array $paths): array
    {
        $ordered = [];
        foreach ($paths as $template => $operations) {
            foreach (self::OPERATIONS as $method) {
                if (!array_key_exists($method, $operations)) {
                    continue;
                }

                $ordered[$template][strtolower($method)] = $operations[$method];
            }
        }

        return $ordered;
    }
}
