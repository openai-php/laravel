<?php

declare(strict_types=1);

namespace OpenAI\Laravel\Pulse\Recorders;

use Carbon\CarbonImmutable;
use Laravel\Pulse\Pulse;
use Laravel\Pulse\Recorders\Concerns\Groups;
use Laravel\Pulse\Recorders\Concerns\Ignores;
use Laravel\Pulse\Recorders\Concerns\Sampling;
use OpenAI\Events\RequestHandled;
use OpenAI\Events\StreamOpened;

/**
 * @internal
 */
class OpenAIRequests
{
    use Groups, Ignores, Sampling;

    /**
     * The type the requests per user are recorded as.
     */
    public const TYPE_USER = 'openai_request_handled_per_user';

    /**
     * The type the requests per endpoint are recorded as.
     */
    public const TYPE_ENDPOINT = 'openai_request_handled_per_endpoint';

    /**
     * The events to listen for. Streamed requests only dispatch a "stream opened" event.
     *
     * @var list<class-string>
     */
    public array $listen = [
        RequestHandled::class,
        StreamOpened::class,
    ];

    /**
     * Create a new recorder instance.
     */
    public function __construct(
        protected Pulse $pulse,
    ) {
        //
    }

    /**
     * Record the request.
     */
    public function record(RequestHandled|StreamOpened $event): void
    {
        [$timestamp, $method, $uri, $userId] = [
            CarbonImmutable::now()->getTimestamp(),
            $event->payload->method->value,
            $event->payload->uri->toString(),
            $this->pulse->resolveAuthenticatedUserId(),
        ];

        $this->pulse->lazy(function () use ($timestamp, $method, $uri, $userId): void {
            if (! $this->shouldSample() || $this->shouldIgnore($uri)) {
                return;
            }

            if ($userId !== null) {
                $this->pulse->record(
                    type: self::TYPE_USER,
                    key: (string) $userId,
                    timestamp: $timestamp,
                )->count();
            }

            $this->pulse->record(
                type: self::TYPE_ENDPOINT,
                key: json_encode([$method, $this->group($uri)], flags: JSON_THROW_ON_ERROR),
                timestamp: $timestamp,
            )->count();
        });
    }
}
