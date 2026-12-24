<?php

declare(strict_types=1);

namespace OpenAI\Laravel;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Container\Container;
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
            /** @var Repository $config */
            $config = $app->make('config');

            $apiKey = $config->get('openai.api_key');
            $organization = $config->get('openai.organization');
            $project = $config->get('openai.project');
            $baseUri = $config->get('openai.base_uri');

            if (! is_string($apiKey) || ($organization !== null && ! is_string($organization))) {
                throw ApiKeyIsMissing::create();
            }

            $factory = OpenAI::factory()
                ->withApiKey($apiKey)
                ->withOrganization($organization)
                ->withHttpClient(new \GuzzleHttp\Client(['timeout' => $config->get('openai.request_timeout', 30)]));

            if (is_string($project)) {
                $factory->withProject($project);
            }

            if (is_string($baseUri)) {
                $factory->withBaseUri($baseUri);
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
            ->give(static function (Container $app): mixed {
                /** @var Repository $config */
                $config = $app->make('config');

                return $config->get('openai.webhook.secret');
            });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/openai.php' => $this->app->configPath('openai.php'),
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
