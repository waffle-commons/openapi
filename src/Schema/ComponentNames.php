<?php

declare(strict_types=1);

namespace Waffle\Commons\OpenApi\Schema;

use ReflectionException;
use Waffle\Commons\OpenApi\Enum\Side;
use Waffle\Commons\Utils\Dto\Shape\DtoShape;

use function array_count_values;
use function array_key_exists;
use function array_keys;
use function preg_replace;
use function str_replace;
use function strrchr;
use function substr;

/**
 * Which component schemas a document needs and what they are called.
 *
 * A DTO is used on the input side when a request body reaches it through
 * constructor parameters, and on the output side when a response body reaches it
 * through readable properties. It is *symmetric* when both sides describe the
 * same shape: same fields, same types, every field required, nothing computed,
 * and every DTO it refers to symmetric too. A DTO that is used on both sides but
 * is not symmetric gets two components, `Name-Input` and `Name-Output`; any
 * other gets one, `Name`.
 *
 * `Name` is the short class name, or the full name with dots for backslashes
 * when two classes share the short one.
 *
 * This class names the components; {@see Reachability}, {@see Symmetry} and
 * {@see EnumSchemas} decide which ones the document needs.
 */
final readonly class ComponentNames
{
    /**
     * @param array<class-string, string> $inputs      The component of each DTO used in a request.
     * @param array<class-string, string> $outputs     The component of each DTO used in a response.
     * @param array<class-string, string> $enums       The component of each backed enum used.
     * @param array<string, array>        $enumSchemas The schema of each enum component, by component name.
     */
    private function __construct(
        public array $inputs,
        public array $outputs,
        public array $enums,
        public array $enumSchemas,
    ) {}

    /**
     * @param array<class-string, DtoShape> $shapes        Every DTO the request and response roots reach.
     * @param list<class-string>            $requestRoots  The DTOs sent as request bodies.
     * @param list<class-string>            $responseRoots The DTOs returned as response bodies.
     *
     * @throws ReflectionException When an enum cannot be reflected.
     */
    public static function plan(array $shapes, array $requestRoots, array $responseRoots): self
    {
        $inputs = Reachability::reach($shapes, $requestRoots, Side::Input);
        $outputs = Reachability::reach($shapes, $responseRoots, Side::Output);
        $symmetric = Symmetry::of($shapes);
        $enums = [
            ...EnumSchemas::of($shapes, $inputs, Side::Input),
            ...EnumSchemas::of($shapes, $outputs, Side::Output),
        ];
        $base = self::baseNames([...array_keys([...$inputs, ...$outputs]), ...array_keys($enums)]);

        $enumNames = [];
        $enumSchemas = [];
        foreach ($enums as $enum => $schema) {
            $enumNames[$enum] = $base[$enum] ?? $enum;
            $enumSchemas[$base[$enum] ?? $enum] = $schema;
        }

        return new self(
            self::sideNames($inputs, $outputs, $symmetric, $base, Side::Input),
            self::sideNames($outputs, $inputs, $symmetric, $base, Side::Output),
            $enumNames,
            $enumSchemas,
        );
    }

    /**
     * @param array<class-string, true>   $used      The DTOs used on `$side`.
     * @param array<class-string, true>   $other     The DTOs used on the other side.
     * @param array<class-string, bool>   $symmetric
     * @param array<class-string, string> $base
     *
     * @return array<class-string, string>
     */
    private static function sideNames(array $used, array $other, array $symmetric, array $base, Side $side): array
    {
        $names = [];
        foreach (array_keys($used) as $class) {
            $split = !($symmetric[$class] ?? false) && array_key_exists($class, $other);
            $names[$class] = ($base[$class] ?? $class) . ($split ? '-' . $side->value : '');
        }

        return $names;
    }

    /**
     * Each class's base name: its short name, or its full name with dots when
     * another class shares the short one. Characters a component name cannot
     * hold become underscores.
     *
     * @param list<class-string> $classes
     *
     * @return array<class-string, string>
     */
    private static function baseNames(array $classes): array
    {
        $short = [];
        foreach ($classes as $class) {
            $last = strrchr($class, '\\');
            $short[$class] = $last === false ? $class : substr($last, 1);
        }

        $counts = array_count_values($short);
        $names = [];
        foreach ($short as $class => $name) {
            $chosen = ($counts[$name] ?? 0) > 1 ? str_replace('\\', '.', $class) : $name;
            $names[$class] = preg_replace('/[^A-Za-z0-9._-]/', '_', $chosen) ?? $chosen;
        }

        return $names;
    }
}
