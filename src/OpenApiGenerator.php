<?php

declare(strict_types=1);

namespace Waffle\Commons\OpenApi;

use JsonException;
use ReflectionException;
use stdClass;
use Waffle\Commons\Contracts\Attribute\Dto;
use Waffle\Commons\Contracts\Routing\MatchedRoute;
use Waffle\Commons\OpenApi\Enum\Side;
use Waffle\Commons\OpenApi\Exception\InvalidAttributeException;
use Waffle\Commons\OpenApi\Operation\PathItems;
use Waffle\Commons\OpenApi\Operation\PathParameters;
use Waffle\Commons\OpenApi\Operation\Responses;
use Waffle\Commons\OpenApi\Operation\RouteSignature;
use Waffle\Commons\OpenApi\Schema\SchemaCatalog;
use Waffle\Commons\Utils\Dto\Shape\DtoShapeReader;
use Waffle\Commons\Utils\Exception\UnsupportedDtoShapeException;

use function count;
use function in_array;
use function json_encode;
use function ksort;

/**
 * Builds an OpenAPI 3.1 document from the application's routes and the typed
 * signatures of their controllers, with no hand-written YAML ([API-01]).
 *
 * The routes come from `RouterInterface::getRoutes()` ([CARRY-04]): each
 * `MatchedRoute` names its path, HTTP methods, route name, controller class and
 * method. The generator reflects on that method at build time, never on a
 * request:
 *
 * - **Path parameters** come from the `{name}` and `{name:constraint}`
 *   placeholders; their type from the controller parameter of the same name
 *   (`int`, `float`, `bool`, else `string`); a string parameter's constraint
 *   becomes its pattern.
 * - **Request body:** the first parameter typed with a `#[Dto]` class, described
 *   by its constructor parameters, as the serializer hydrates it.
 * - **Responses**, as the kernel converts what the controller returns: a
 *   `#[Dto]` is a `200` JSON body described by its readable properties; an
 *   `array` a `200` JSON body; a `string` a `200` HTML page; `void` a `204`; any
 *   other type a bare `200`. A nullable return adds the `204`.
 *
 * - **What a signature cannot say** comes from the contracts' `#[OA\*]`
 *   attributes: `Operation` (summary, description, tags, deprecated) on the
 *   method or, as defaults, on the controller class; `Response` rewrites a status
 *   documented above or adds another; `Property` describes a DTO field (see
 *   {@see SchemaCatalog}).
 *
 * DTO and enum schemas are shared through `components/schemas` (see
 * {@see SchemaCatalog}). Without any attribute the document is valid, if terse:
 * it carries no descriptions beyond the status texts.
 *
 * Each route's controller method is reflected once per generation
 * ({@see RouteSignature}); the path parameters, the responses and the operation
 * ids each have their own class under `Operation\`.
 *
 * Stateless: every call reflects again and keeps nothing.
 */
final readonly class OpenApiGenerator
{
    public const string OPENAPI_VERSION = '3.1.1';

    /** The methods documented for a route that accepts any method. */
    public const array ANY_METHODS = ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'];

    public function __construct(
        private DtoShapeReader $reader = new DtoShapeReader(),
    ) {}

    /**
     * @param list<MatchedRoute> $routes
     *
     * @return array The document, ready for {@see self::encode()}.
     *
     * @throws ReflectionException          When a route names a controller method that does not exist.
     * @throws UnsupportedDtoShapeException When a DTO uses a construct the document cannot describe.
     * @throws InvalidAttributeException    When an `#[OA\Response]` names no HTTP status or no `#[Dto]` class.
     */
    public function generate(array $routes, string $title = 'API', string $version = '1.0.0'): array
    {
        $signatures = [];
        $requestRoots = [];
        $responseRoots = [];
        foreach ($routes as $route) {
            $signature = RouteSignature::of($route);
            $signatures[] = $signature;
            if ($signature->body !== null) {
                $requestRoots[] = $signature->body[0];
            }

            $responseRoots = [...$responseRoots, ...$signature->responseRoots];
        }

        $catalog = SchemaCatalog::build(
            $this->reader->readGraph(...$requestRoots, ...$responseRoots),
            $requestRoots,
            $responseRoots,
        );

        $paths = [];
        $operationIds = [];
        foreach ($signatures as $signature) {
            $route = $signature->route;
            $template = PathParameters::template($route->path);
            $parameters = PathParameters::of($route->path, $signature->method);
            $methods = $route->methods === [] ? self::ANY_METHODS : $route->methods;
            foreach ($methods as $httpMethod) {
                if (!in_array($httpMethod, PathItems::OPERATIONS, true)) {
                    continue;
                }

                $operationId = PathItems::operationId($route->name, $httpMethod, count($methods) > 1, $operationIds);
                $operationIds[$operationId] = true;
                $paths[$template][$httpMethod] = self::operation(
                    $signature,
                    $httpMethod,
                    $operationId,
                    $parameters,
                    $catalog,
                );
            }
        }

        ksort($paths);
        $document = [
            'openapi' => self::OPENAPI_VERSION,
            'info' => ['title' => $title, 'version' => $version],
            'paths' => $paths === [] ? new stdClass() : PathItems::ordered($paths),
        ];

        $components = $catalog->components();
        if ($components !== []) {
            $document['components'] = ['schemas' => $components];
        }

        return $document;
    }

    /**
     * The document as pretty-printed JSON, ending with a newline.
     *
     * @throws JsonException When a value cannot be encoded (a string that is not UTF-8).
     */
    public function encode(array $document): string
    {
        return (
            json_encode(
                $document,
                JSON_THROW_ON_ERROR
                | JSON_PRETTY_PRINT
                | JSON_UNESCAPED_SLASHES
                | JSON_UNESCAPED_UNICODE
                | JSON_PRESERVE_ZERO_FRACTION,
            ) . "\n"
        );
    }

    /**
     * @param list<array> $parameters The route's path parameters.
     *
     * @throws ReflectionException
     * @throws InvalidAttributeException
     */
    private static function operation(
        RouteSignature $signature,
        string $httpMethod,
        string $operationId,
        array $parameters,
        SchemaCatalog $catalog,
    ): array {
        $operation = AttributeReader::operation($signature->method, $signature->controller)
        + ['operationId' => $operationId];
        if ($parameters !== []) {
            $operation['parameters'] = $parameters;
        }

        $body = $signature->body;
        if ($body !== null) {
            $operation['requestBody'] = [
                'required' => $body[1],
                'content' => ['application/json' => ['schema' => $catalog->dto($body[0], Side::Input)]],
            ];
        }

        $operation['responses'] = Responses::of($signature, $httpMethod, $catalog);

        return $operation;
    }
}
