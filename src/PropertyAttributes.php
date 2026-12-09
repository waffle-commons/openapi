<?php

declare(strict_types=1);

namespace Waffle\Commons\OpenApi;

use ReflectionClass;
use ReflectionException;
use Waffle\Commons\Contracts\OpenApi\Attribute\Property;

/**
 * Reads the `#[OA\Property]` of a DTO field at build time ([API-01]): the
 * constructor parameter's on the request side, the property's on the response
 * side. {@see AttributeReader} reads the operation-level attributes.
 *
 * Stateless: every call reflects again and keeps nothing.
 *
 * @internal Used by {@see SchemaCatalog} and {@see AttributeReader}; the public
 *           entry points are AttributeReader::inputProperty() and outputProperty().
 */
final readonly class PropertyAttributes
{
    /**
     * The `#[OA\Property]` on the constructor parameter a request field comes from.
     *
     * @param class-string $class
     *
     * @throws ReflectionException
     */
    public static function input(string $class, string $name): ?Property
    {
        foreach (new ReflectionClass($class)->getConstructor()?->getParameters() ?? [] as $parameter) {
            if ($parameter->name === $name) {
                return ($parameter->getAttributes(Property::class)[0] ?? null)?->newInstance();
            }
        }

        return null;
    }

    /**
     * The `#[OA\Property]` on the property a response field comes from.
     *
     * @param class-string $class
     *
     * @throws ReflectionException
     */
    public static function output(string $class, string $name): ?Property
    {
        $reflection = new ReflectionClass($class);
        if (!$reflection->hasProperty($name)) {
            return null;
        }

        return ($reflection->getProperty($name)->getAttributes(Property::class)[0] ?? null)?->newInstance();
    }
}
