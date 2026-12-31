<?php

namespace Tests;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Laravel\Pulse\Facades\Pulse;
use OpenAI\Laravel\Facades\OpenAI;
use PHPUnit\Framework\Attributes\Test;

class EventsDisabled extends PulseTestCase
{
    protected bool $eventsEnabled = false;

    #[Test]
    public function requests_are_not_dispatched_as_events(): void
    {
        $this->mockResponses($this->listResponse(), $this->streamResponse());

        Event::fake();

        OpenAI::models()->list();
        OpenAI::completions()->createStreamed(['model' => 'gpt-3.5-turbo-instruct', 'prompt' => 'PHP is ']);

        Event::assertNothingDispatched();
    }

    #[Test]
    public function the_recorder_records_nothing(): void
    {
        $this->mockResponses($this->listResponse());

        OpenAI::models()->list();
        Pulse::ingest();

        $this->assertSame(0, DB::table('pulse_entries')->count());
    }
}
