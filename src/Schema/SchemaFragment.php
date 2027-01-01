<?php

declare(strict_types=1);

namespace Waffle\Commons\OpenApi\Schema;

use stdClass;

/**
 * The small JSON Schema pieces {@see SchemaCatalog} assembles: a reference, an
 * object, a scalar, a nullable reference.
 *
 * @internal Used by {@see SchemaCatalog}.
 */
final readonly class SchemaFragment
{
    private const string REF_PREFIX = '#/components/schemas/';

    /**
     * @return array{'$ref': string}
     */
    public static function reference(string $name): array
    {
        return ['$ref' => self::REF_PREFIX . $name];
    }

    /**
     * @param array<string, array> $properties
     * @param list<string>         $required
     */
    public static function object(array $properties, array $required): array
    {
        $schema = ['type' => 'object', 'properties' => $properties === [] ? new stdClass() : $properties];
        if ($required !== []) {
            $schema['required'] = $required;
        }

        return $schema;
    }

    /**
     * @return array{type: string|list<string>}
     */
    public static function scalar(string $type, bool $nullable): array
    {
        return ['type' => $nullable ? [$type, 'null'] : $type];
    }

    /**
     * @param array{'$ref': string} $reference
     */
    public static function nullable(array $reference, bool $nullable): array
    {
        return $nullable ? ['oneOf' => [$reference, ['type' => 'null']]] : $reference;
    }
}
