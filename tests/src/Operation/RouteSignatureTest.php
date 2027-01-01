<?php

declare(strict_types=1);

namespace WaffleTests\Commons\OpenApi\Operation;

use PHPUnit\Framework\Attributes\CoversClass;
use Waffle\Commons\OpenApi\Operation\RouteSignature;
use WaffleTests\Commons\OpenApi\AbstractTestCase as TestCase;
use WaffleTests\Commons\OpenApi\Fixture\Controller\DocumentedController;
use WaffleTests\Commons\OpenApi\Fixture\Controller\OrderController;
use WaffleTests\Commons\OpenApi\Fixture\CreateOrder;
use WaffleTests\Commons\OpenApi\Fixture\Documented\ProblemView;
use WaffleTests\Commons\OpenApi\Fixture\Documented\UserView;
use WaffleTests\Commons\OpenApi\Fixture\OrderView;
use WaffleTests\Commons\OpenApi\Fixture\Routes;

#[CoversClass(RouteSignature::class)]
final class RouteSignatureTest extends TestCase
{
    /** M-api-async-13: a route is reflected once, whatever the number of HTTP methods it serves. */
    public function testARouteIsReadOnceForEveryOperationItServes(): void
    {
        $route = Routes::route(
            OrderController::class,
            'update',
            '/orders/{id:\\d+}',
            ['PUT', 'PATCH'],
            'orders_update',
        );

        $signature = RouteSignature::of($route);

        static::assertSame($route, $signature->route);
        static::assertSame('update', $signature->method->name);
        static::assertSame(OrderController::class, $signature->controller->getName());
        static::assertSame([CreateOrder::class, true], $signature->body);
        static::assertSame([OrderView::class], $signature->responseRoots);
    }

    public function testAnOptionalBodyIsNotRequiredAndAPlainReturnIsNoRoot(): void
    {
        $signature = RouteSignature::of(Routes::route(OrderController::class, 'search', '/s', ['POST'], 's'));

        static::assertSame([CreateOrder::class, false], $signature->body);
        static::assertSame([], $signature->responseRoots);
    }

    public function testTheDocumentedBodiesAreResponseRootsToo(): void
    {
        $signature = RouteSignature::of(Routes::route(DocumentedController::class, 'show', '/u/{id}', ['GET'], 'u'));

        static::assertNull($signature->body);
        static::assertSame([UserView::class, ProblemView::class], $signature->responseRoots);
    }
}
