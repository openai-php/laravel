<?php

namespace Tests\Pulse;

use GuzzleHttp\Psr7\Response;
use Illuminate\Auth\GenericUser;
use Illuminate\Support\Facades\DB;
use Laravel\Pulse\Facades\Pulse;
use OpenAI\Exceptions\ServerException;
use OpenAI\Laravel\Facades\OpenAI;
use OpenAI\Laravel\Pulse\Recorders\OpenAIRequests;
use PHPUnit\Framework\Attributes\Test;
use Tests\PulseTestCase;

class Recorder extends PulseTestCase
{
    #[Test]
    public function it_records_requests_per_endpoint(): void
    {
        $this->mockResponses($this->listResponse(), $this->listResponse());

        OpenAI::models()->list();
        OpenAI::models()->list();
        Pulse::ingest();

        $entries = DB::table('pulse_entries')->get();

        $this->assertCount(2, $entries);
        $this->assertSame([OpenAIRequests::TYPE_ENDPOINT], $entries->pluck('type')->unique()->all());
        $this->assertSame(['["GET","models"]'], $entries->pluck('key')->unique()->all());
    }

    #[Test]
    public function it_records_requests_per_authenticated_user(): void
    {
        $this->mockResponses($this->listResponse());

        $this->actingAs(new GenericUser(['id' => 'a1b2']));

        OpenAI::models()->list();
        Pulse::ingest();

        $entry = DB::table('pulse_entries')->where('type', OpenAIRequests::TYPE_USER)->sole();

        // The raw identifier, as that is what Pulse resolves the users with.
        $this->assertSame('a1b2', $entry->key);
        $this->assertSame(1, DB::table('pulse_entries')->where('type', OpenAIRequests::TYPE_ENDPOINT)->count());
    }

    #[Test]
    public function it_does_not_record_a_user_for_guests(): void
    {
        $this->mockResponses($this->listResponse());

        OpenAI::models()->list();
        Pulse::ingest();

        $this->assertSame(0, DB::table('pulse_entries')->where('type', OpenAIRequests::TYPE_USER)->count());
        $this->assertSame(1, DB::table('pulse_entries')->where('type', OpenAIRequests::TYPE_ENDPOINT)->count());
    }

    #[Test]
    public function it_records_streamed_requests(): void
    {
        $this->mockResponses($this->streamResponse());

        OpenAI::completions()->createStreamed(['model' => 'gpt-3.5-turbo-instruct', 'prompt' => 'PHP is ']);
        Pulse::ingest();

        $this->assertSame(
            ['["POST","completions"]'],
            DB::table('pulse_entries')->where('type', OpenAIRequests::TYPE_ENDPOINT)->pluck('key')->all(),
        );
    }

    #[Test]
    public function it_does_not_record_failed_requests(): void
    {
        $this->mockResponses(new Response(500, ['Content-Type' => 'application/json'], '{"error":{"message":"Oops","type":"server_error","param":null,"code":null}}'));

        try {
            OpenAI::models()->list();
        } catch (ServerException) {
            // ..
        }
        Pulse::ingest();

        $this->assertSame(0, DB::table('pulse_entries')->count());
    }
}
