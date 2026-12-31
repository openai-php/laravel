<?php

namespace Tests;

use OpenAI\Laravel\ServiceProvider;
use OpenAI\Laravel\WebhookServiceProvider;
use Orchestra\Testbench\TestCase;

class WebhookTestCase extends TestCase
{
    protected bool $webhookEnabled = true;

    protected function getPackageProviders($app): array
    {
        return [
            ServiceProvider::class,
            WebhookServiceProvider::class,
        ];
    }

    /**
     * The webhook route is registered while the providers boot, so the
     * configuration has to be in place before that happens.
     */
    protected function defineEnvironment($app): void
    {
        $app['config']->set('openai.webhook', [
            'enabled' => $this->webhookEnabled,
            'uri' => '/openai/webhook',
            'secret' => 'whsec_MfKQ9r8GKYqrTwjUPD8ILPZIo2LaLaSw',
        ]);
    }
}
