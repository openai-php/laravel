<?php

declare(strict_types=1);

namespace OpenAI\Laravel;

use Illuminate\Container\Container;
use Illuminate\Contracts\Events\Dispatcher as DispatcherContract;
use Illuminate\Contracts\Support\DeferrableProvider;
use Illuminate\Support\ServiceProvider as BaseServiceProvider;
use OpenAI;
use OpenAI\Client;
use OpenAI\Contracts\ClientContract;
use OpenAI\Laravel\Commands\InstallCommand;
use OpenAI\Laravel\Exceptions\ApiKeyIsMissing;
use OpenAI\Webhooks\WebhookSignatureVerifier;

/**
 * @internal
 */
final class ServiceProvider extends BaseServiceProvider implements DeferrableProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(OpenAI\Factory::class, static function (Container $app): OpenAI\Factory {
            $apiKey = config('openai.api_key');
            $organization = config('openai.organization');
            $adminApiKey = config('openai.admin_api_key');
            $project = config('openai.project');
            $baseUri = config('openai.base_uri');
            $timeout = config('openai.request_timeout', 30);

            if (! is_string($apiKey) || ($organization !== null && ! is_string($organization))) {
                throw ApiKeyIsMissing::create();
            }

            $factory = OpenAI::factory()
                ->withApiKey($apiKey)
                ->withOrganization($organization)
                ->withHttpClient(new \GuzzleHttp\Client(['timeout' => is_numeric($timeout) ? (float) $timeout : 0]));

            if (is_string($adminApiKey) && $adminApiKey !== '') {
                $factory->withAdminApiKey($adminApiKey);
            }

            if (is_string($project)) {
                $factory->withProject($project);
            }

            if (is_string($baseUri)) {
                $factory->withBaseUri($baseUri);
            }

            if (config('openai.events.enabled') && $app->bound(DispatcherContract::class)) {
                // Resolved on every event, so that a dispatcher swapped later on (e.g. `Event::fake()`) is honoured.
                $factory->withEventDispatcher(
                    static fn (object $event): mixed => $app->make(DispatcherContract::class)->dispatch($event)
                );
            }

            return $factory;
        });

        $this->app->singleton(ClientContract::class, static function (Container $app): Client {
            return $app->make(OpenAI\Factory::class)->make();
        });

        $this->app->alias(OpenAI\Factory::class, 'openai.factory');
        $this->app->alias(ClientContract::class, 'openai');
        $this->app->alias(ClientContract::class, Client::class);

        $this->app
            ->when(WebhookSignatureVerifier::class)
            ->needs('$secret')
            ->give(fn () => config('openai.webhook.secret'));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/openai.php' => config_path('openai.php'),
            ]);

            $this->commands([
                InstallCommand::class,
            ]);
        }
    }

    /**
     * Get the services provided by the provider.
     *
     * @return array<int, string>
     */
    public function provides(): array
    {
        return [
            WebhookSignatureVerifier::class,
            Client::class,
            ClientContract::class,
            OpenAI\Factory::class,
            'openai',
            'openai.factory',
        ];
    }
}
