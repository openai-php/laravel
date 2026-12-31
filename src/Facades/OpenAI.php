<?php

declare(strict_types=1);

namespace OpenAI\Laravel\Facades;

use Illuminate\Support\Facades\Facade;
use OpenAI\Contracts\ClientContract;
use OpenAI\Contracts\ResponseContract;
use OpenAI\Laravel\Testing\OpenAIFake;
use OpenAI\Responses\StreamResponse;

/**
 * @method static void addResponses(array<array-key, mixed> $responses)
 * @method static \OpenAI\Resources\Agents agents()
 * @method static void assertNotSent(string $resource, callable|null $callback = null)
 * @method static void assertNothingSent()
 * @method static void assertSent(string $resource, callable|int|null $callback = null)
 * @method static \OpenAI\Resources\Assistants assistants()
 * @method static \OpenAI\Resources\Audio audio()
 * @method static \OpenAI\Resources\Batches batches()
 * @method static \OpenAI\Resources\Chat chat()
 * @method static \OpenAI\Resources\Completions completions()
 * @method static \OpenAI\Resources\Containers containers()
 * @method static \OpenAI\Resources\ContentProvenanceChecks contentProvenanceChecks()
 * @method static \OpenAI\Resources\Conversations conversations()
 * @method static \OpenAI\Resources\Decisions decisions()
 * @method static \OpenAI\Resources\Embeddings embeddings()
 * @method static \OpenAI\Resources\Edits edits()
 * @method static \OpenAI\Resources\Files files()
 * @method static \OpenAI\Resources\FineTunes fineTunes()
 * @method static \OpenAI\Resources\FineTuning fineTuning()
 * @method static \OpenAI\Resources\Images images()
 * @method static \OpenAI\Resources\Live live()
 * @method static \OpenAI\Resources\Models models()
 * @method static \OpenAI\Resources\Moderations moderations()
 * @method static \OpenAI\Resources\Realtime realtime()
 * @method static \OpenAI\Resources\Responses responses()
 * @method static \OpenAI\Resources\Skills skills()
 * @method static \OpenAI\Resources\Threads threads()
 * @method static \OpenAI\Resources\Uploads uploads()
 * @method static \OpenAI\Resources\Usage usage()
 * @method static \OpenAI\Resources\Vaults vaults()
 * @method static \OpenAI\Resources\VectorStores vectorStores()
 * @method static \OpenAI\Resources\Webhooks webhooks()
 * @method static \OpenAI\Client withHttpHeaders(array<string, string> $headers)
 */
final class OpenAI extends Facade
{
    /**
     * Get the registered name of the component.
     */
    protected static function getFacadeAccessor(): string
    {
        return 'openai';
    }

    /**
     * @param  array<array-key, ResponseContract|StreamResponse|string>  $responses
     */
    public static function fake(array $responses = []): OpenAIFake /** @phpstan-ignore-line */
    {
        // A deferred service provider registered after the swap would bind the real client over the fake
        if (isset(self::$app) && method_exists(self::$app, 'loadDeferredProvider')) {
            self::$app->loadDeferredProvider(ClientContract::class);
        }

        $fake = new OpenAIFake($responses);
        self::swap($fake);

        // Classes that get the client injected resolve the contract, not the facade's "openai" alias
        if (isset(self::$app)) {
            self::$app->instance(ClientContract::class, $fake);
        }

        return $fake;
    }
}
