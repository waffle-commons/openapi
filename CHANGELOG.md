# Changelog — waffle-commons/openapi

All notable changes to this component are documented in this file.
The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and the project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).
Released in lockstep with the Waffle Commons umbrella tag.

## [Unreleased]

### Security
- S-B1-02 (MEDIUM, queue).
- S-B1-07 (LOW, queue).
- S-B1-08 (LOW, queue).
- S-A03-04 (LOW, openapi).
- Second audit, S-A02-03 (LOW, openapi).
- Second audit, S-A03-01 (MEDIUM, skeleton).

### Changed
- `InvalidAttributeException` implements contracts' root `WaffleExceptionInterface` (§10.5, B12).
- M-api-async-02 (LOW, M): `OpenApiGenerator` and `Schema\ComponentNames` split along their seams into `@internal` classes (`Operation\RouteSignature`, `PathParameters`, `Responses`, `PathItems`; `Schema\Reachability`, `Symmetry`, `EnumSchemas`); the document is unchanged.
- M-api-async-13 (INFO, S): each route's controller method is reflected, and its request body found, once per document instead of once per HTTP method.
- M-api-async-03 (INFO, S): `Schema\SchemaFragment` holds the JSON Schema pieces `SchemaCatalog` assembles, and `PropertyAttributes` reads the `#[OA\Property]` of a DTO field (`AttributeReader::inputProperty()` and `outputProperty()` forward to it).
- M-api-async-12 (LOW, S): `ApiDocsMiddleware` takes its `OpenApiGenerator` (optional, like `openapi:generate`) and an `enabled` flag (default `false`); unless it is `true`, both documentation paths fall through to the pipeline. **An application that mounts it must now pass `enabled: $debug`**, or its documentation route disappears.
- M-api-async-09 (LOW, S): a `#[Dto]` enum is not a DTO here either (a response body, a parameter, a return type), the rule the serializer shares.
- `openapi:generate` writes through utils' `AtomicFile` (an unpredictable temporary name, removed on failure).
- **Breaking:** requires PHP `^8.5.14` (was `^8.5`), the security release of December 2026.
- CI: TruffleHog v3.100.1 (pinned with its `version:` input), igor-php 0.11.0 (pinned for every step of the igor job), Composer 2.11.2 and the Codecov CLI v11.3.2, each a fixed release.
- Development dependencies: PHPUnit 12.5.45, psalm 6.21.4, igor-php `^0.11.0` and mago `^1.61`. `phpunit.xml` drops `cacheResult`, the PHPUnit 12.5 default.
- `composer igor` runs `scripts/igor-pinned.sh`: igor-php 0.11.0, the release pinned there, kept in `vendor/` after its first download.
- `composer mago` runs `scripts/mago-pinned.sh`: Mago 1.61.0, the release pinned there, checked against its SHA-256 before it runs, kept in `vendor/` after its first download.
- `igor.json`: `Psr\` is back among the safe namespaces, which igor's own defaults include.

## [0.1.0-beta7] — 2026-11

**Theme: first release — OpenAPI 3.1 generation from routes and DTOs (API-01).**

### Added
- Initial scaffold from `waffle-commons/component-template`: CI pipeline (Mago, Igor, PHPUnit,
  TruffleHog, SBOM, Psalm taint analysis), Dependabot, Mago zero-baseline configuration.
- **OpenAPI 3.1 generation (`[API-01]`):**
  - `OpenApiGenerator` — builds the document from `RouterInterface::getRoutes()` and build-time reflection
    on each controller method: paths and typed path parameters (a string parameter's route constraint is
    its `pattern`), the first `#[Dto]` parameter as the JSON request body, and responses that follow the
    kernel's conversion of the returned value (`#[Dto]` → `200` with its schema, `array` → `200` JSON,
    `string` → `200` HTML, `void` → `204`, a nullable return adds `204`). `encode()` writes pretty JSON.
  - `Schema\SchemaCatalog` and `Schema\ComponentNames` — DTO and backed-enum schemas from the `utils`
    `DtoShapeReader`, shared under `components/schemas`; a DTO whose request and response shapes differ
    and that the document uses on both sides gets `Name-Input` and `Name-Output`.
  - `Command\GenerateCommand` — `openapi:generate [--output=<path>|-] [--title=…] [--api-version=…]`, a
    `Console\CommandInterface` registered in `bin/waffle`; it writes the document atomically.
  - The tests validate the generated document against the official OpenAPI 3.1 schema (iteration
    2026-08-03, stored verbatim in `tests/fixtures/` with its notice) and pin it with a golden file.
  - `AttributeReader` — reads the contracts' `#[OA\Operation]` (summary, description, tags, deprecated;
    class-level defaults), `#[OA\Response]` (rewrites a documented status, adds any other, optional
    `#[Dto]` body) and `#[OA\Property]` (a field's `description` and `examples`, request side from the
    constructor parameter, response side from the property). A response status outside 100–599 or a body
    type that is not a `#[Dto]` raises `Exception\InvalidAttributeException`, which `openapi:generate`
    reports as a failed generation.
  - `Middleware\ApiDocsMiddleware` — the development documentation: `GET /_docs` answers a Swagger UI
    5.33.3 page (jsDelivr, both files pinned by Subresource Integrity, its own Content-Security-Policy that
    allows the one inline start-up script by its hash), `GET /_docs/openapi.json` the document generated
    from the routes at that moment; every other request goes down the pipeline. Mounted in debug mode
    only, so in production both paths fall through to the router.

### Changed
- Requires `waffle-commons/utils` (the DTO-shape reader); the `mago guard` perimeter permits
  `Waffle\Commons\Utils\**`. `opis/json-schema` ^2.6 and `nyholm/psr7` ^1.8 are development dependencies.
