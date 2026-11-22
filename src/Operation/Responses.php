<?php

declare(strict_types=1);

namespace Waffle\Commons\OpenApi\Operation;

use ReflectionException;
use ReflectionNamedType;
use stdClass;
use Waffle\Commons\OpenApi\AttributeReader;
use Waffle\Commons\OpenApi\Enum\Side;
use Waffle\Commons\OpenApi\Exception\InvalidAttributeException;
use Waffle\Commons\OpenApi\Schema\SchemaCatalog;

/**
 * The responses of one operation: what the kernel makes of the returned value,
 * rewritten and completed by the method's `#[OA\Response]` attributes.
 *
 * @internal Used by {@see \Waffle\Commons\OpenApi\OpenApiGenerator}.
 */
final readonly class Responses
{
    /**
     * @return array<int, array> Keyed by status code.
     *
     * @throws ReflectionException
     * @throws InvalidAttributeException When an `#[OA\Response]` names no HTTP status or no `#[Dto]` class.
     */
    public static function of(RouteSignature $signature, string $httpMethod, SchemaCatalog $catalog): array
    {
        $responses = AttributeReader::documentResponses(
            self::implied($signature, $catalog),
            $signature->method,
            $catalog,
        );
        if ($httpMethod === 'HEAD') {
            // A response to HEAD carries the headers of a GET, never its body.
            foreach ($responses as $status => $response) {
                unset($response['content']);
                $responses[$status] = $response;
            }
        }

        return $responses;
    }

    /**
     * The responses the kernel produces from what the controller returns.
     *
     * @return array<int, array>
     */
    private static function implied(RouteSignature $signature, SchemaCatalog $catalog): array
    {
        $returned = $signature->method->getReturnType();
        $name = $returned instanceof ReflectionNamedType ? $returned->getName() : null;
        if ($name === 'void' || $name === 'null') {
            return ['204' => ['description' => 'No Content']];
        }

        $dto = $signature->returnedDto;
        $ok = match (true) {
            $dto !== null => [
                'description' => 'OK',
                'content' => ['application/json' => ['schema' => $catalog->dto($dto, Side::Output)]],
            ],
            $name === 'array' => ['description' => 'OK', 'content' => ['application/json' => new stdClass()]],
            $name === 'string' => ['description' => 'OK', 'content' => ['text/html' => new stdClass()]],
            default => ['description' => 'OK'],
        };

        $responses = ['200' => $ok];
        if ($returned !== null && $returned->allowsNull() && $name !== 'mixed') {
            $responses['204'] = ['description' => 'No Content'];
        }

        return $responses;
    }
}
