<?php

declare(strict_types=1);

namespace Waffle\Commons\OpenApi\Schema;

use BackedEnum;
use ReflectionEnum;
use ReflectionEnumBackedCase;
use ReflectionException;
use Waffle\Commons\OpenApi\Enum\Side;
use Waffle\Commons\Utils\Dto\Shape\DtoShape;
use Waffle\Commons\Utils\Dto\Shape\Enum\TypeKind;

use function array_key_exists;
use function assert;
use function enum_exists;
use function is_a;

/**
 * The schemas of the backed enums a side's DTOs refer to.
 *
 * @internal Used by {@see ComponentNames}.
 */
final readonly class EnumSchemas
{
    /**
     * The enums a side's DTOs refer to, directly or as list elements, keyed by
     * enum class.
     *
     * @param array<class-string, DtoShape> $shapes
     * @param array<class-string, true>     $classes The DTOs used on `$side`.
     *
     * @return array<class-string, array{type: string, enum: list<int|string>}>
     *
     * @throws ReflectionException
     */
    public static function of(array $shapes, array $classes, Side $side): array
    {
        $enums = [];
        foreach ($shapes as $class => $shape) {
            if (!array_key_exists($class, $classes)) {
                continue;
            }

            foreach ($side === Side::Input ? $shape->inputs : $shape->outputs as $field) {
                $type = $field->type->item ?? $field->type;
                $enum = $type->class;
                if (
                    $type->kind !== TypeKind::Enum
                    || $enum === null
                    || !enum_exists($enum)
                    || !is_a($enum, BackedEnum::class, true)
                ) {
                    continue;
                }

                $enums[$enum] = [
                    'type' => $type->backing === TypeKind::Int ? 'integer' : 'string',
                    'enum' => self::backingValues($enum),
                ];
            }
        }

        return $enums;
    }

    /**
     * The backing value of each case of a backed enum, in declaration order.
     *
     * @param class-string<BackedEnum> $enum
     *
     * @return list<int|string>
     *
     * @throws ReflectionException
     */
    private static function backingValues(string $enum): array
    {
        $values = [];
        foreach (new ReflectionEnum($enum)->getCases() as $case) {
            assert($case instanceof ReflectionEnumBackedCase, 'A backed enum has backed cases.');
            $values[] = $case->getBackingValue();
        }

        return $values;
    }
}
