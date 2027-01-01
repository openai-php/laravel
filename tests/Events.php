<?php

namespace Tests;

use Illuminate\Support\Facades\Event;
use OpenAI\Events\RequestHandled;
use OpenAI\Events\StreamOpened;
use OpenAI\Factory;
use OpenAI\Laravel\Facades\OpenAI;
use PHPUnit\Framework\Attributes\Test;

class Events extends PulseTestCase
{
    #[Test]
    public function requests_are_dispatched_as_laravel_events(): void
    {
        $this->mockResponses($this->listResponse());

        $events = [];
        Event::listen(RequestHandled::class, function (RequestHandled $event) use (&$events): void {
            $events[] = $event;
        });

        $response = OpenAI::models()->list();

        $this->assertCount(1, $events);
        $this->assertSame('models', $events[0]->payload->uri->toString());
        $this->assertSame($response, $events[0]->response);
    }

    #[Test]
    public function streamed_requests_are_dispatched_as_laravel_events(): void
    {
        $this->mockResponses($this->streamResponse());

        Event::fake([StreamOpened::class]);

        OpenAI::completions()->createStreamed(['model' => 'gpt-3.5-turbo-instruct', 'prompt' => 'PHP is ']);

        Event::assertDispatched(StreamOpened::class, 1);
        Event::assertNotDispatched(RequestHandled::class);
    }

    #[Test]
    public function a_client_resolved_before_the_events_are_faked_dispatches_to_the_fake(): void
    {
        $this->mockResponses($this->listResponse());

        $client = OpenAI::getFacadeRoot();

        Event::fake([RequestHandled::class]);

        $client->models()->list();

        Event::assertDispatched(RequestHandled::class, 1);
    }

    #[Test]
    public function clients_made_from_the_factory_dispatch_events(): void
    {
        $this->mockResponses($this->listResponse());

        Event::fake([RequestHandled::class]);

        $this->app?->make(Factory::class)->make()->models()->list();

        Event::assertDispatched(RequestHandled::class, 1);
    }

    #[Test]
    public function events_are_disabled_by_default(): void
    {
        $config = require __DIR__.'/../config/openai.php';

        $this->assertFalse($config['events']['enabled']);
    }

    #[Test]
    public function events_can_be_enabled_with_a_truthy_value(): void
    {
        // What `OPENAI_EVENTS_ENABLED=1` ends up as.
        $this->app?->make('config')->set('openai.events.enabled', '1');

        $this->mockResponses($this->listResponse());

        Event::fake([RequestHandled::class]);

        OpenAI::models()->list();

        Event::assertDispatched(RequestHandled::class, 1);
    }
}
