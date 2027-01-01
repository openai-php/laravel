<?php

namespace Tests;

use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Pulse\PulseServiceProvider as LaravelPulseServiceProvider;
use Livewire\LivewireServiceProvider;
use OpenAI\Factory;
use OpenAI\Laravel\Pulse\Recorders\OpenAIRequests;
use OpenAI\Laravel\PulseServiceProvider;
use OpenAI\Laravel\ServiceProvider;
use Orchestra\Testbench\TestCase;
use ReflectionClass;

class PulseTestCase extends TestCase
{
    use RefreshDatabase;

    /**
     * The configuration of the recorder, has to be in place before the providers boot.
     *
     * @var array<string, mixed>
     */
    protected array $recorder = [];

    /**
     * Whether the requests are dispatched as events, has to be in place before the client is made.
     */
    protected bool $eventsEnabled = true;

    protected function getPackageProviders($app): array
    {
        return [
            LivewireServiceProvider::class,
            LaravelPulseServiceProvider::class,
            ServiceProvider::class,
            PulseServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);

        $app['config']->set('openai.api_key', 'test');
        $app['config']->set('openai.events.enabled', $this->eventsEnabled);

        // Only our recorder, so the assertions do not have to care about what Pulse itself records.
        $app['config']->set('pulse.recorders', [
            OpenAIRequests::class => [
                'enabled' => true,
                'sample_rate' => 1,
                'ignore' => [],
                'groups' => [],
                ...$this->recorder,
            ],
        ]);
    }

    protected function defineDatabaseMigrations(): void
    {
        $pulse = (string) (new ReflectionClass(LaravelPulseServiceProvider::class))->getFileName();

        $this->loadMigrationsFrom(dirname($pulse, 2).'/database/migrations');
    }

    /**
     * Makes the client answer the given responses instead of calling the API.
     */
    protected function mockResponses(Response ...$responses): void
    {
        $this->app?->extend(Factory::class, fn (Factory $factory): Factory => $factory->withHttpClient(
            new HttpClient(['handler' => HandlerStack::create(new MockHandler($responses))])
        ));
    }

    protected function listResponse(): Response
    {
        return new Response(200, ['Content-Type' => 'application/json'], '{"object":"list","data":[],"first_id":null,"last_id":null,"has_more":false}');
    }

    protected function streamResponse(): Response
    {
        return new Response(200, ['Content-Type' => 'text/event-stream'], "data: [DONE]\n\n");
    }
}
