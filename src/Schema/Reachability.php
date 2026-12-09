<?php

declare(strict_types=1);

namespace Waffle\Commons\OpenApi\Schema;

use Waffle\Commons\OpenApi\Enum\Side;
use Waffle\Commons\Utils\Dto\Shape\DtoShape;

use function array_key_exists;
use function array_pop;

/**
 * The DTOs a side of the document reaches from its roots: a request body through
 * constructor parameters, a response body through readable properties.
 *
 * @internal Used by {@see ComponentNames}.
 */
final readonly class Reachability
{
    /**
     * @param array<class-string, DtoShape> $shapes
     * @param list<class-string>            $roots
     *
     * @return array<class-string, true>
     */
    public static function reach(array $shapes, array $roots, Side $side): array
    {
        $reached = [];
        $pending = $roots;
        while ($pending !== []) {
            $class = array_pop($pending);
            $shape = $shapes[$class] ?? null;
            if ($shape === null || array_key_exists($class, $reached)) {
                continue;
            }

            $reached[$class] = true;
            foreach ($side === Side::Input ? $shape->inputs : $shape->outputs as $field) {
                $nested = $field->type->referencedDto();
                if ($nested !== null) {
                    $pending[] = $nested;
                }
            }
        }

        return $reached;
    }
}
