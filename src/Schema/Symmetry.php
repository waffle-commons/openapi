<?php

declare(strict_types=1);

namespace Waffle\Commons\OpenApi\Schema;

use Waffle\Commons\Utils\Dto\Shape\DtoShape;

use function count;

/**
 * Whether each DTO is symmetric: its inputs and outputs describe one shape (same
 * fields, same types, every field required, nothing computed) and every DTO it
 * refers to is symmetric too.
 *
 * @internal Used by {@see ComponentNames}.
 */
final readonly class Symmetry
{
    /**
     * A DTO starts symmetric when its own fields match, then loses it when it
     * refers to an asymmetric DTO, until nothing changes: a cycle of symmetric
     * DTOs stays symmetric.
     *
     * @param array<class-string, DtoShape> $shapes
     *
     * @return array<class-string, bool>
     */
    public static function of(array $shapes): array
    {
        $symmetric = [];
        foreach ($shapes as $class => $shape) {
            $symmetric[$class] = self::matchesItself($shape);
        }

        do {
            $changed = false;
            foreach ($shapes as $class => $shape) {
                if (!($symmetric[$class] ?? false) || !self::dependsOnAsymmetric($shape, $symmetric)) {
                    continue;
                }

                $symmetric[$class] = false;
                $changed = true;
            }
        } while ($changed);

        return $symmetric;
    }

    /**
     * @param array<class-string, bool> $symmetric
     */
    private static function dependsOnAsymmetric(DtoShape $shape, array $symmetric): bool
    {
        foreach ($shape->dependencies() as $dependency) {
            if (!($symmetric[$dependency] ?? true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether a DTO's own inputs and outputs describe one shape: the same
     * names with the same types, every input required, no output computed.
     */
    private static function matchesItself(DtoShape $shape): bool
    {
        if (count($shape->inputs) !== count($shape->outputs)) {
            return false;
        }

        foreach ($shape->inputs as $input) {
            $output = $shape->output($input->name);
            if (
                $output === null
                || $output->computed
                || !$input->required
                || $output->type->describe() !== $input->type->describe()
            ) {
                return false;
            }
        }

        return true;
    }
}
