<?php

namespace App\Support\Scramble;

use Dedoc\Scramble\Scramble;
use Dedoc\Scramble\Support\Generator\MediaType;
use Dedoc\Scramble\Support\Generator\OpenApi;
use Dedoc\Scramble\Support\Generator\Operation;
use Dedoc\Scramble\Support\Generator\Parameter;
use Dedoc\Scramble\Support\Generator\Reference;
use Dedoc\Scramble\Support\Generator\Response;
use Dedoc\Scramble\Support\Generator\Schema;
use Dedoc\Scramble\Support\Generator\SecurityRequirement;
use Dedoc\Scramble\Support\Generator\SecurityScheme;
use Dedoc\Scramble\Support\Generator\Tag;
use Dedoc\Scramble\Support\Generator\Types\IntegerType;
use Dedoc\Scramble\Support\Generator\Types\ObjectType;
use Dedoc\Scramble\Support\Generator\Types\StringType;
use Illuminate\Support\Facades\File;

/**
 * Adds what Scramble cannot infer from the routes: tracking-token auth, required
 * headers, and the RFC 9457 error responses thrown by ApiProblemException.
 */
final class ApiDocumentation
{
    private const TRACKING_SCHEME = 'TrackingToken';

    private const CLIENT_TRACKING_OPERATIONS = [
        'GET /tickets/{ticketNumber}',
        'POST /tickets/{ticketNumber}/comments',
    ];

    /**
     * Operation tags keyed by "METHOD /path". Checked before TAGS_BY_PREFIX.
     *
     * @var array<string, string>
     */
    private const TAGS = [
        'POST /tickets' => 'Tickets',
        'GET /tickets/{ticketNumber}' => 'Client Tracking',
        'POST /tickets/{ticketNumber}/comments' => 'Client Tracking',
    ];

    /** @var array<string, string> */
    private const TAGS_BY_PREFIX = [
        '/source' => 'Source Tickets',
        '/webhooks' => 'PMS Webhooks',
    ];

    /**
     * Keyed by "METHOD /path" relative to the documented server (/api/v1).
     * Validation (422) responses for FormRequest routes are left to Scramble.
     *
     * @var array<string, array<int, string>>
     */
    private const ERROR_RESPONSES = [
        'POST /tickets' => [
            401 => 'Missing, invalid, or revoked token.',
            403 => 'The token cannot create tickets, or the source app is inactive.',
            413 => 'The request exceeds 5 MB, or a screenshot exceeds 2 MB.',
        ],
        'GET /tickets/{ticketNumber}' => [
            404 => 'No ticket matches the number and the X-Tracking-Token.',
        ],
        'POST /tickets/{ticketNumber}/comments' => [
            404 => 'No ticket matches the number and the X-Tracking-Token.',
        ],
        'GET /source/tickets' => [
            401 => 'Missing, invalid, or revoked token.',
            403 => 'The token cannot access source tickets, or the source app is inactive.',
            422 => 'The user_id query parameter is missing or invalid.',
        ],
        'GET /source/tickets/{ticketNumber}' => [
            401 => 'Missing, invalid, or revoked token.',
            403 => 'The token cannot access source tickets, or the source app is inactive.',
            404 => 'No ticket with this number belongs to the given user_id.',
            422 => 'The user_id query parameter is missing or invalid.',
        ],
        'POST /source/tickets/{ticketNumber}/comments' => [
            401 => 'Missing, invalid, or revoked token.',
            403 => 'The token cannot access source tickets, or the source app is inactive.',
            404 => 'No ticket with this number belongs to the given user_id.',
        ],
        'POST /webhooks/pms/{provider}' => [
            401 => 'Stale timestamp, invalid signature, or webhook secret not configured.',
            404 => 'Unknown PMS provider.',
        ],
    ];

    public static function configure(): void
    {
        Scramble::afterOpenApiGenerated(self::enhance(...));
    }

    private static function enhance(OpenApi $openApi): void
    {
        $guide = File::get(resource_path('docs/api-guide.md'));
        $openApi->info->description .= "\n\n".str_replace('{base_url}', url('/api/v1'), $guide);

        $tags = [];

        $openApi->components->addSecurityScheme(
            self::TRACKING_SCHEME,
            SecurityScheme::apiKey('header', 'X-Tracking-Token')
                ->setDescription('Token returned once when the ticket was created. Required for client tracking endpoints.'),
        );

        $problemSchema = $openApi->components->addSchema('ProblemDetails', self::problemDetailsSchema());

        foreach ($openApi->paths as $path) {
            $route = '/'.ltrim(preg_replace('#^/?api/v1(/|$)#', '/', $path->path), '/');

            foreach ($path->operations as $operation) {
                $key = strtoupper($operation->method).' '.$route;

                if (in_array($key, self::CLIENT_TRACKING_OPERATIONS, true)) {
                    $operation->security = [new SecurityRequirement([self::TRACKING_SCHEME => []])];
                }

                $tag = self::TAGS[$key] ?? self::TAGS_BY_PREFIX[self::prefixOf($route)] ?? null;

                if ($tag !== null) {
                    $operation->tags = [$tag];
                    $tags[$tag] = new Tag($tag);
                }

                self::addHeaders($operation, $key);
                self::addErrorResponses($operation, $key, $problemSchema);
            }
        }

        $openApi->tags = array_values($tags);
    }

    private static function prefixOf(string $route): string
    {
        return '/'.explode('/', ltrim($route, '/'))[0];
    }

    private static function addHeaders(Operation $operation, string $key): void
    {
        $headers = match ($key) {
            'POST /tickets' => [
                'Idempotency-Key' => 'Client-generated key. Repeating a request with the same key returns the original ticket (200) instead of creating a duplicate.',
            ],
            'POST /webhooks/pms/{provider}' => [
                'X-PMS-Timestamp' => 'Unix timestamp (seconds) when the PMS sent the event. Rejected when outside the tolerance window.',
                'X-PMS-Signature' => 'HMAC signature of the timestamp and raw request body, computed with the provider webhook secret.',
            ],
            default => [],
        };

        $parameters = [];

        foreach ($headers as $name => $description) {
            $parameters[] = Parameter::make($name, 'header')
                ->required(true)
                ->description($description)
                ->setSchema(Schema::fromType(new StringType));
        }

        if ($parameters !== []) {
            $operation->addParameters($parameters);
        }
    }

    private static function addErrorResponses(Operation $operation, string $key, Reference $problemSchema): void
    {
        foreach (self::ERROR_RESPONSES[$key] ?? [] as $status => $description) {
            $response = Response::make($status)
                ->setDescription($description)
                ->addContent('application/problem+json', new MediaType($problemSchema));

            $operation->addResponse($response);
        }
    }

    private static function problemDetailsSchema(): Schema
    {
        $type = new ObjectType;
        $type->addProperty('type', new StringType);
        $type->addProperty('title', new StringType);
        $type->addProperty('status', new IntegerType);
        $type->addProperty('detail', new StringType);
        $type->addProperty('instance', new StringType);
        $type->addProperty('errors', new ObjectType);
        $type->addRequired(['title', 'status']);

        return Schema::fromType($type);
    }
}
