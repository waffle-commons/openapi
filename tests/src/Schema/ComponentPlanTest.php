<?php

declare(strict_types=1);

namespace WaffleTests\Commons\OpenApi\Schema;

use PHPUnit\Framework\Attributes\CoversClass;
use Waffle\Commons\OpenApi\Enum\Side;
use Waffle\Commons\OpenApi\Schema\EnumSchemas;
use Waffle\Commons\OpenApi\Schema\Reachability;
use Waffle\Commons\OpenApi\Schema\Symmetry;
use Waffle\Commons\Utils\Dto\Shape\DtoShapeReader;
use WaffleTests\Commons\OpenApi\AbstractTestCase as TestCase;
use WaffleTests\Commons\OpenApi\Fixture\Address;
use WaffleTests\Commons\OpenApi\Fixture\Contact;
use WaffleTests\Commons\OpenApi\Fixture\CreateOrder;
use WaffleTests\Commons\OpenApi\Fixture\Envelope;
use WaffleTests\Commons\OpenApi\Fixture\Priority;

/** The steps that decide which components a document needs (M-api-async-02). */
#[CoversClass(Reachability::class)]
#[CoversClass(Symmetry::class)]
#[CoversClass(EnumSchemas::class)]
final class ComponentPlanTest extends TestCase
{
    public function testASideReachesTheDtosItsFieldsReferTo(): void
    {
        $shapes = new DtoShapeReader()->readGraph(Envelope::class);

        static::assertSame(
            [Envelope::class => true, Contact::class => true],
            Reachability::reach($shapes, [Envelope::class], Side::Input),
        );
        static::assertSame([], Reachability::reach($shapes, [Address::class], Side::Input));
    }

    public function testADtoThatEmbedsAnAsymmetricOneIsAsymmetric(): void
    {
        $symmetry = Symmetry::of(new DtoShapeReader()->readGraph(Envelope::class, Address::class));

        static::assertSame([Envelope::class => false, Contact::class => false, Address::class => true], [
            Envelope::class => $symmetry[Envelope::class] ?? null,
            Contact::class => $symmetry[Contact::class] ?? null,
            Address::class => $symmetry[Address::class] ?? null,
        ]);
    }

    public function testTheEnumsOfASideAreListedWithTheirBackingValues(): void
    {
        $shapes = new DtoShapeReader()->readGraph(CreateOrder::class);
        $enums = EnumSchemas::of($shapes, [CreateOrder::class => true], Side::Input);

        static::assertArrayHasKey(Priority::class, $enums);
        static::assertSame([], EnumSchemas::of($shapes, [], Side::Input));
    }
}
