<?php

declare(strict_types=1);

namespace OpenAI\Laravel;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider as BaseServiceProvider;

/**
 * Registers the webhook route. This cannot live in the main service provider,
 * as that one is deferred and therefore not booted on incoming requests.
 *
 * @internal
 */
final class WebhookServiceProvider extends BaseServiceProvider
{
    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (! config('openai.webhook.enabled')) {
            return;
        }

        Route::group([
            'domain' => config('openai.webhook.domain'),
            'as' => 'openai.',
        ], fn () => $this->loadRoutesFrom(__DIR__.'/../routes/web.php'));
    }
}
