<?php

declare(strict_types=1);

namespace OpenAI\Laravel;

use Illuminate\Support\ServiceProvider as BaseServiceProvider;
use Laravel\Pulse\Livewire\Card;
use Livewire\LivewireManager;
use OpenAI\Laravel\Pulse\Livewire\OpenAIRequestsCard;

/**
 * Registers the Laravel Pulse card. This cannot live in the main service
 * provider, as that one is deferred and therefore not booted on requests
 * to the Pulse dashboard.
 *
 * @internal
 */
final class PulseServiceProvider extends BaseServiceProvider
{
    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'openai-php');

        $this->callAfterResolving('livewire', function (LivewireManager $livewire): void {
            // Livewire may be installed without Laravel Pulse.
            if (! class_exists(Card::class)) {
                return;
            }

            $livewire->component('openai.pulse.requests', OpenAIRequestsCard::class);
        });
    }
}
