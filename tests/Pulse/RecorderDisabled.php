<?php

namespace Tests\Pulse;

use Illuminate\Support\Facades\DB;
use Laravel\Pulse\Facades\Pulse;
use OpenAI\Laravel\Facades\OpenAI;
use PHPUnit\Framework\Attributes\Test;
use Tests\PulseTestCase;

class RecorderDisabled extends PulseTestCase
{
    protected array $recorder = ['enabled' => false];

    #[Test]
    public function it_records_nothing_when_disabled(): void
    {
        $this->mockResponses($this->listResponse());

        OpenAI::models()->list();
        Pulse::ingest();

        $this->assertSame(0, DB::table('pulse_entries')->count());
    }
}
