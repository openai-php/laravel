<?php

namespace Tests;

use Illuminate\Routing\Router;
use PHPUnit\Framework\Attributes\Test;

class WebhooksDisabled extends WebhookTestCase
{
    protected bool $webhookEnabled = false;

    #[Test]
    public function webhook_route_is_not_registered_when_webhook_is_disabled(): void
    {
        $router = $this->app?->get('router');
        assert($router instanceof Router);
        $this->assertFalse($router->has('openai.webhook'));
    }
}
