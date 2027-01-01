<?php

declare(strict_types=1);

namespace Waffle\Commons\OpenApi\Schema;

use BackedEnum;
use ReflectionException;
use stdClass;
use Waffle\Commons\Contracts\OpenApi\Attribute\Property;
use Waffle\Commons\OpenApi\Enum\Side;
use Waffle\Commons\OpenApi\PropertyAttributes;
use Waffle\Commons\Utils\Dto\Shape\DtoShape;
use Waffle\Commons\Utils\Dto\Shape\Enum\TypeKind;
use Waffle\Commons\Utils\Dto\Shape\FieldType;

use function ksort;

/**
 * The component schemas of one OpenAPI document: one per backed enum, and one
 * per `#[Dto]` side the operations use ([API-01]).
 *
 * A request body is described by the DTO's constructor parameters, as the
 * serializer hydrates it; a response body by its readable properties, as the
 * serializer writes it. Both come from the `utils` DtoShapeReader, so the
 * document and the serializer agree. {@see ComponentNames} decides which
 * components exist and what they are called. An `#[OA\Property]` adds a field's
 * description and example: the constructor parameter's on the request side, the
 * property's on the response side.
 *
 * Built once per document and immutable: no state survives a generation.
 */
final readonly class SchemaCatalog
{
    /**
     * @param array<class-string, DtoShape> $shapes
     */
    private function __construct(
        private array $shapes,
        private ComponentNames $names,
    ) {}

    /**
     * @param array<class-string, DtoShape> $shapes        Every DTO the request and response roots reach.
     * @param list<class-string>            $requestRoots  The DTOs sent as request bodies.
     * @param list<class-string>            $responseRoots The DTOs returned as response bodies.
     *
     * @throws ReflectionException When an enum cannot be reflected.
     */
    public static function build(array $shapes, array $requestRoots, array $responseRoots): self
    {
        return new self($shapes, ComponentNames::plan($shapes, $requestRoots, $responseRoots));
    }

    /**
     * A reference to the schema of `$class` on `$side`.
     *
     * @return array{'$ref': string}
     */
    public function dto(string $class, Side $side): array
    {
        $names = $side === Side::Input ? $this->names->inputs : $this->names->outputs;

        return SchemaFragment::reference($names[$class] ?? $class);
    }

    /**
     * The schema of a field's type on `$side`: a JSON type, or a reference to a
     * DTO or enum component, `null` added when the field is nullable.
     */
    public function type(FieldType $type, Side $side): array
    {
        $class = $type->class ?? '';

        return match ($type->kind) {
            TypeKind::Int => SchemaFragment::scalar('integer', $type->nullable),
            TypeKind::Float => SchemaFragment::scalar('number', $type->nullable),
            TypeKind::String => SchemaFragment::scalar('string', $type->nullable),
            TypeKind::Bool => SchemaFragment::scalar('boolean', $type->nullable),
            TypeKind::Enum => SchemaFragment::nullable(
                SchemaFragment::reference($this->names->enums[$class] ?? $class),
                $type->nullable,
            ),
            TypeKind::Dto => SchemaFragment::nullable($this->dto($class, $side), $type->nullable),
            TypeKind::List => [
                'type' => $type->nullable ? ['array', 'null'] : 'array',
                'items' => $type->item === null ? new stdClass() : $this->type($type->item, $side),
            ],
        };
    }

    /**
     * The component schemas, sorted by name.
     *
     * @return array<string, array>
     *
     * @throws ReflectionException When a DTO cannot be reflected for its `#[OA\Property]` attributes.
     */
    public function components(): array
    {
        $components = $this->names->enumSchemas;
        foreach ($this->shapes as $class => $shape) {
            $input = $this->names->inputs[$class] ?? null;
            if ($input !== null) {
                $components[$input] = $this->inputSchema($shape);
            }

            // A symmetric DTO used on both sides has one component, already built.
            $output = $this->names->outputs[$class] ?? null;
            if ($output !== null) {
                $components[$output] ??= $this->outputSchema($shape);
            }
        }

        ksort($components);

        return $components;
    }

    /**
     * What a request may send: the constructor parameters, required when they
     * have no default and are not nullable.
     *
     * @throws ReflectionException
     */
    private function inputSchema(DtoShape $shape): array
    {
        $properties = [];
        $required = [];
        foreach ($shape->inputs as $field) {
            $property = $this->type($field->type, Side::Input);
            if ($field->hasDefault) {
                $property['default'] = $field->default instanceof BackedEnum ? $field->default->value : $field->default;
            }

            $properties[$field->name] = self::documented($property, PropertyAttributes::input(
                $shape->class,
                $field->name,
            ));
            if ($field->required) {
                $required[] = $field->name;
            }
        }

        return SchemaFragment::object($properties, $required);
    }

    /**
     * What a response carries: every readable property, always present
     * (`null` included); a computed one is read-only.
     *
     * @throws ReflectionException
     */
    private function outputSchema(DtoShape $shape): array
    {
        $properties = [];
        $required = [];
        foreach ($shape->outputs as $field) {
            $property = $this->type($field->type, Side::Output);
            if ($field->computed) {
                $property['readOnly'] = true;
            }

            $properties[$field->name] = self::documented($property, PropertyAttributes::output(
                $shape->class,
                $field->name,
            ));
            $required[] = $field->name;
        }

        return SchemaFragment::object($properties, $required);
    }

    /**
     * A field schema with what its `#[OA\Property]` says: a description, and an
     * example written as JSON Schema's `examples`.
     */
    private static function documented(array $schema, ?Property $property): array
    {
        if ($property?->description !== null) {
            $schema['description'] = $property->description;
        }

        if ($property?->example !== null) {
            $schema['examples'] = [$property->example];
        }

        return $schema;
    }
}
