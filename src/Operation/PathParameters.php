<?php

declare(strict_types=1);

namespace Waffle\Commons\OpenApi\Operation;

use ReflectionMethod;
use ReflectionNamedType;

use function preg_match_all;
use function preg_replace;

/**
 * A route path as OpenAPI writes it, and its typed path parameters.
 *
 * @internal Used by {@see \Waffle\Commons\OpenApi\OpenApiGenerator}.
 */
final readonly class PathParameters
{
    /** A route placeholder, as the router parses it: `{name}` or `{name:constraint}`. */
    private const string PLACEHOLDER = '/\{([a-zA-Z_]\w*)(?::([^}]+))?\}/';

    /** The path with each placeholder's constraint removed: `{id:\d+}` becomes `{id}`. */
    public static function template(string $path): string
    {
        return preg_replace(self::PLACEHOLDER, '{$1}', $path) ?? $path;
    }

    /**
     * One path parameter per placeholder, in path order, typed from the controller
     * parameter of the same name; a string parameter's constraint becomes its pattern.
     *
     * @return list<array>
     */
    public static function of(string $path, ReflectionMethod $method): array
    {
        $types = [];
        foreach ($method->getParameters() as $parameter) {
            $type = $parameter->getType();
            $types[$parameter->getName()] = $type instanceof ReflectionNamedType ? $type->getName() : 'string';
        }

        $placeholders = [];
        preg_match_all(self::PLACEHOLDER, $path, $placeholders, PREG_SET_ORDER);

        $parameters = [];
        foreach ($placeholders as $placeholder) {
            $name = $placeholder[1] ?? '';
            $schema = ['type' => match ($types[$name] ?? 'string') {
                'int' => 'integer',
                'float' => 'number',
                'bool' => 'boolean',
                default => 'string',
            }];
            // JSON Schema applies `pattern` to strings only.
            $constraint = $placeholder[2] ?? '';
            if ($constraint !== '' && $schema['type'] === 'string') {
                $schema['pattern'] = '^(?:' . $constraint . ')$';
            }

            $parameters[] = ['name' => $name, 'in' => 'path', 'required' => true, 'schema' => $schema];
        }

        return $parameters;
    }
}
