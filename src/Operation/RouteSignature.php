<?php

declare(strict_types=1);

namespace Waffle\Commons\OpenApi\Operation;

use ReflectionClass;
use ReflectionException;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionType;
use Waffle\Commons\Contracts\Routing\MatchedRoute;
use Waffle\Commons\OpenApi\AttributeReader;
use Waffle\Commons\OpenApi\Exception\InvalidAttributeException;
use Waffle\Commons\Utils\Dto\Shape\DtoShapeReader;

use function class_exists;

/**
 * What one route's controller method says, read once per document whatever the
 * number of HTTP methods the route serves (M-api-async-13).
 *
 * @internal Built by {@see \Waffle\Commons\OpenApi\OpenApiGenerator} for one generation.
 */
final readonly class RouteSignature
{
    /**
     * @param ReflectionClass<object>    $controller    The route's controller class.
     * @param array{class-string, bool}|null $body      The request body DTO and whether a request must send it.
     * @param class-string|null          $returnedDto   The `#[Dto]` the method returns, if it returns one.
     * @param list<class-string>         $responseRoots Every DTO a response of the method carries.
     */
    private function __construct(
        public MatchedRoute $route,
        public ReflectionMethod $method,
        public ReflectionClass $controller,
        public ?array $body,
        public ?string $returnedDto,
        public array $responseRoots,
    ) {}

    /**
     * @throws ReflectionException       When the route names a controller method that does not exist.
     * @throws InvalidAttributeException When an `#[OA\Response]` names no HTTP status or no `#[Dto]` class.
     */
    public static function of(MatchedRoute $route): self
    {
        $method = new ReflectionMethod($route->className, $route->method);
        $returned = self::dtoClass($method->getReturnType());
        $documented = AttributeReader::bodyTypes($method);

        return new self(
            $route,
            $method,
            new ReflectionClass($route->className),
            self::body($method),
            $returned,
            $returned === null ? $documented : [$returned, ...$documented],
        );
    }

    /**
     * The first parameter typed with a `#[Dto]` class, and whether a request must
     * send it (it is neither nullable nor defaulted).
     *
     * @return array{class-string, bool}|null
     *
     * @throws ReflectionException
     */
    private static function body(ReflectionMethod $method): ?array
    {
        foreach ($method->getParameters() as $parameter) {
            $class = self::dtoClass($parameter->getType());
            if ($class !== null) {
                return [$class, !$parameter->allowsNull() && !$parameter->isDefaultValueAvailable()];
            }
        }

        return null;
    }

    /**
     * The `#[Dto]` class a type names, if it names one.
     *
     * @return class-string|null
     */
    private static function dtoClass(?ReflectionType $type): ?string
    {
        if (!$type instanceof ReflectionNamedType || $type->isBuiltin()) {
            return null;
        }

        $class = $type->getName();
        if (!class_exists($class) || !DtoShapeReader::isDto($class)) {
            return null;
        }

        return $class;
    }
}
